{{-- editorial/partials/copyediting-panel.blade.php
     Isi tab Copyediting di halaman detail naskah (menggantikan "Proses review" saat naskah di copyediting).
     Butuh: $copyeditingPanel (App\Support\CopyeditingPanel::for), $journal, $submission.
     Tata letak: kartu kiri (info penugasan + bagian bernomor ikon) dan kartu kanan (utas bergaris waktu). --}}
@php
    ['copyediting' => $copyediting, 'canAssign' => $canAssign, 'locked' => $locked, 'copyEditors' => $copyEditors, 'history' => $copyHistory, 'actions' => $copyActions, 'files' => $copyFiles, 'canClose' => $canClose, 'phase' => $copyPhase] = $copyeditingPanel;
    $statusLabel = ['assigned' => 'Ditugaskan', 'in_progress' => 'Dikerjakan', 'completed' => 'Selesai'];
    $statusTone  = ['assigned' => 'neutral', 'in_progress' => 'gold', 'completed' => 'ok'];
    $label       = 'text-[11px] font-semibold uppercase tracking-wide text-muted';
    $fileSize    = fn ($bytes) => $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.').' MB' : number_format(max($bytes, 1024) / 1024, 0, ',', '.').' KB';
    $dotTone     = ['copyedit_sent' => 'bg-ok', 'copyedit_author_responded' => 'bg-ok', 'copyedit_revision_sent' => 'bg-gold'];
    $tiles       = ['info' => 'bg-info-soft text-info', 'ok' => 'bg-ok-soft text-ok', 'gold' => 'bg-gold-soft text-gold-dark', 'warn' => 'bg-warn-soft text-warn'];
@endphp
<div class="grid items-start gap-4 xl:grid-cols-3">
    <section class="overflow-hidden rounded-xl border border-line-strong bg-white shadow-card xl:col-span-2">
        <header class="flex items-start gap-3 px-4 pt-4">
            <span class="mt-0.5 h-8 w-1 shrink-0 rounded-full bg-gold" aria-hidden="true"></span>
            <div class="min-w-0">
                <h2 class="text-lg font-bold tracking-tight text-ink">Copy Editor</h2>
                <p class="mt-0.5 text-xs text-muted">Proses penyuntingan naskah oleh copy editor sebelum dipublikasikan.</p>
            </div>
        </header>

        <div class="space-y-2.5 p-4">
            @if ($copyediting)
                <dl class="grid divide-y divide-line-strong/60 rounded-lg bg-sand sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x">
                    <div class="flex items-start gap-2.5 px-3 py-2">
                        <div class="min-w-0"><dt class="{{ $label }}">Copy Editor</dt><dd class="truncate text-xs font-semibold text-ink" title="{{ $copyediting->copyeditor->email }}">{{ $copyediting->copyeditor->name }}</dd></div>
                    </div>
                    <div class="flex items-start gap-2.5 px-3 py-2">
                        <div class="min-w-0"><dt class="{{ $label }}">Ditugaskan oleh</dt><dd class="truncate text-xs text-ink">{{ $copyediting->assigner->name }}</dd></div>
                    </div>
                    <div class="flex items-start gap-2.5 px-3 py-2">
                        <div class="min-w-0"><dt class="{{ $label }}">Tenggat</dt><dd class="text-xs text-ink"><x-due-badge :at="$copyediting->due_date" /></dd></div>
                    </div>
                    <div class="flex items-start gap-2.5 px-3 py-2">
                        <div class="min-w-0"><dt class="{{ $label }}">Status</dt><dd class="mt-0.5"><x-badge :tone="$statusTone[$copyediting->status] ?? 'neutral'">{{ $statusLabel[$copyediting->status] ?? $copyediting->status }}</x-badge></dd></div>
                    </div>
                </dl>

                @if ($copyediting->notes)
                    <div class="flex gap-2.5 rounded-lg border border-l-4 border-line-strong border-l-info bg-white p-2.5">
                        <div class="min-w-0 flex-1">
                            <h3 class="text-xs font-bold text-ink">Catatan penugasan</h3>
                            <p class="mt-1.5 whitespace-pre-line rounded-md bg-sand px-2.5 py-1.5 text-xs text-ink/90">{{ $copyediting->notes }}</p>
                            @if ($locked)
                                <p class="mt-2 text-xs text-muted">Copy Editor tidak bisa diganti karena hasil sunting sudah diunggah.</p>
                            @endif
                        </div>
                    </div>
                @elseif ($locked)
                    <p class="text-xs text-muted">Copy Editor tidak bisa diganti karena hasil sunting sudah diunggah.</p>
                @endif
            @else
                <p class="rounded-lg bg-sand px-3 py-2 text-xs text-muted">Belum ada Copy Editor. {{ $canAssign ? 'Pilih Copy Editor di formulir di bawah.' : 'Section Editor atau EIC akan menugaskannya.' }}</p>
            @endif

            @php
                $correctionVersion = \App\Models\SubmissionFile::COPYEDIT_CORRECTION_VERSION;
                $sent            = $copyediting?->sent_to_author_at !== null;
                $sentFiles       = $copyFiles->where('version_number', '!=', $correctionVersion)->filter(fn () => $sent);
                $draftFiles      = $copyFiles->where('version_number', '!=', $correctionVersion)->reject(fn () => $sent);
                $correctionFiles = $copyFiles->where('version_number', $correctionVersion);
                $fileGroups = [
                    ['Hasil sunting', 'Dikirim ke author '.($copyediting?->sent_to_author_at ? \App\Support\Wita::format($copyediting->sent_to_author_at) : ''), $sentFiles, 'ok'],
                    ['Berkas perbaikan', $copyediting?->revision_sent_at ? 'Dikirim ke Section Editor dan author '.\App\Support\Wita::format($copyediting->revision_sent_at) : 'Belum dikirim', $correctionFiles, 'gold'],
                    ['Draf Copy Editor', 'Belum dikirim ke author', $draftFiles, 'info'],
                ];
            @endphp
            @foreach ($fileGroups as [$heading, $caption, $group, $tone])
                @if ($group->isNotEmpty())
                    <div class="flex gap-2.5 rounded-lg border p-2.5 border-l-4 {{ $tone === 'ok' ? 'border-ok/30 border-l-ok bg-ok-soft/40' : ($tone === 'gold' ? 'border-line-strong border-l-gold bg-white' : 'border-line-strong border-l-info bg-white') }}">
                        <div class="min-w-0 flex-1">
                            <h3 class="text-xs font-bold text-ink">{{ $heading }}</h3>
                            <ul class="mt-1.5 space-y-1.5">
                                @foreach ($group as $file)
                                    <li class="flex items-center gap-2.5 rounded-md bg-white px-2.5 py-1.5 ring-1 ring-line">
                                        <span class="min-w-0 flex-1">
                                            <a href="{{ route('journal.editorial.copyediting.files.download', [$journal, $submission, $file]) }}" class="block truncate text-xs font-semibold text-ink underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                                            <span class="block text-xs text-muted">{{ $caption }}</span>
                                        </span>
                                        <span class="shrink-0 text-xs text-muted">{{ $fileSize($file->file_size ?? 0) }}</span>
                                        <a href="{{ route('journal.editorial.copyediting.files.download', [$journal, $submission, $file]) }}" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-line-strong text-ink transition hover:bg-sand" title="Unduh {{ $file->file_name }}" aria-label="Unduh {{ $file->file_name }}"><x-icon name="download" class="h-4 w-4" /></a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif
            @endforeach

            @if ($copyediting?->copyeditor_notes)
                <div class="flex gap-2.5 rounded-lg border border-l-4 border-line-strong border-l-gold bg-white p-2.5">
                    <div class="min-w-0 flex-1">
                        <h3 class="text-xs font-bold text-ink">Catatan Copy Editor untuk author</h3>
                        <p class="mt-1.5 whitespace-pre-line rounded-md bg-sand px-2.5 py-1.5 text-xs text-ink/90">{{ $copyediting->copyeditor_notes }}</p>
                    </div>
                </div>
            @endif

            @if ($copyediting?->author_response)
                @php $approved = $copyediting->author_response === 'approved'; @endphp
                <div class="flex gap-2.5 rounded-lg border p-2.5 border-l-4 {{ $approved ? 'border-ok/30 border-l-ok bg-ok-soft/40' : 'border-warn/30 border-l-warn bg-warn-soft/40' }}">
                    <div class="min-w-0 flex-1">
                        <h3 class="text-xs font-bold text-ink">{{ $approved ? 'Menyetujui hasil sunting' : 'Meminta perbaikan' }}</h3>
                        @if ($copyediting->author_response_notes)
                            <p class="mt-1.5 whitespace-pre-line rounded-md bg-white px-2.5 py-1.5 text-xs text-ink/90 ring-1 ring-line">{{ $copyediting->author_response_notes }}</p>
                        @endif
                        <p class="mt-1.5 text-xs text-muted">Jawaban author · {{ \App\Support\Wita::format($copyediting->author_responded_at) }}</p>
                    </div>
                </div>
            @endif

            @if ($copyediting && $copyPhase !== \App\Models\Copyediting::PHASE_COMPLETED)
                <div class="flex flex-wrap items-center justify-between gap-2.5 rounded-lg bg-sand px-3 py-2 text-xs">
                    <p class="text-muted">
                        @switch ($copyPhase)
                            @case (\App\Models\Copyediting::PHASE_DRAFTING) Copy Editor belum mengirim hasil sunting ke author. @break
                            @case (\App\Models\Copyediting::PHASE_AWAITING_AUTHOR) Menunggu jawaban author. @break
                            @case (\App\Models\Copyediting::PHASE_CORRECTING) Menunggu Copy Editor mengirim perbaikan yang diminta author. @break
                            @default Siap ditutup. Naskah akan masuk tahap produksi.
                        @endswitch
                    </p>
                    @if ($canClose)
                        <form method="POST" action="{{ route('journal.editorial.copyediting.close', [$journal, $submission]) }}" data-confirm="Tutup copyediting? Naskah akan masuk tahap produksi.">
                            @csrf
                            <x-button type="submit" variant="gold" size="sm">Tutup copyediting</x-button>
                        </form>
                    @endif
                </div>
            @endif
        </div>

        @if ($canAssign)
            <form method="POST" action="{{ route('journal.editorial.copyediting.assign', [$journal, $submission]) }}" class="space-y-2.5 border-t border-line bg-sand/40 p-4">
                @csrf
                <h3 class="text-xs font-bold text-ink">{{ $copyediting ? 'Ganti Copy Editor' : 'Tugaskan Copy Editor' }}</h3>
                @if (count($copyEditors) === 0)
                    <x-alert type="warning">Belum ada Copy Editor aktif di jurnal ini. Admin Jurnal dapat menambahkannya di Pengguna &amp; Peran.</x-alert>
                @endif
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-select size="compact" name="copyeditor_id" label="Copy Editor" required :options="$copyEditors" :value="old('copyeditor_id', $copyediting?->copyeditor_id)" placeholder="Pilih Copy Editor" />
                    <x-input size="compact" type="date" name="due_date" label="Tenggat" :value="old('due_date', $copyediting?->due_date?->format('Y-m-d'))" hint="Kosong = bawaan tahap." />
                </div>
                <x-textarea size="compact" name="notes" label="Catatan untuk Copy Editor" rows="2" maxlength="2000" :value="old('notes', $copyediting?->notes)" />
                <x-button type="submit" variant="gold" size="sm" :disabled="count($copyEditors) === 0">{{ $copyediting ? 'Simpan penugasan' : 'Tugaskan' }}</x-button>
            </form>
        @endif
    </section>

    <section class="overflow-hidden rounded-xl border border-line-strong bg-white shadow-card">
        <header class="flex items-center gap-3 px-4 pt-4">
            <span class="h-6 w-1 shrink-0 rounded-full bg-gold" aria-hidden="true"></span>
            <h2 class="text-base font-bold tracking-tight text-ink">Utas Copyediting</h2>
        </header>

        <div class="p-4">
            @if ($copyHistory->isEmpty())
                <p class="text-xs text-muted">Belum ada aktivitas.</p>
            @else
                <ol class="max-h-[28rem] space-y-0 overflow-y-auto overscroll-contain">
                    @foreach ($copyHistory as $log)
                        <li class="relative pb-4 pl-6 last:pb-0">
                            @unless ($loop->last)
                                <span class="absolute bottom-0 left-[5px] top-3 w-px bg-line-strong" aria-hidden="true"></span>
                            @endunless
                            <span class="absolute left-0 top-1.5 h-[11px] w-[11px] rounded-full {{ $dotTone[$log->action] ?? 'bg-info' }}" aria-hidden="true"></span>
                            <p class="text-xs font-bold text-ink">{{ $copyActions[$log->action] ?? $log->action }}</p>
                            @if ($log->description)
                                <p class="text-xs text-ink/80">{{ $log->description }}</p>
                            @endif
                            <p class="text-xs text-muted">{{ $log->user?->name }} · {{ \App\Support\Wita::format($log->created_at) }}</p>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </section>
</div>
