{{-- editorial/partials/copyediting-panel.blade.php
     Isi tab Copyediting di halaman detail naskah (menggantikan "Proses review" saat naskah di copyediting).
     Butuh: $copyeditingPanel (App\Support\CopyeditingPanel::for), $journal, $submission.
     Tata letak: satu kartu (info penugasan + berkas + catatan) dengan tombol Riwayat di header yang membuka panel samping bergaris waktu. --}}
@php
    ['copyediting' => $copyediting, 'canAssign' => $canAssign, 'locked' => $locked, 'copyEditors' => $copyEditors, 'history' => $copyHistory, 'actions' => $copyActions, 'files' => $copyFiles, 'canClose' => $canClose, 'phase' => $copyPhase] = $copyeditingPanel;
    $statusLabel = ['assigned' => 'Ditugaskan', 'in_progress' => 'Dikerjakan', 'completed' => 'Selesai'];
    $statusTone  = ['assigned' => 'neutral', 'in_progress' => 'gold', 'completed' => 'ok'];
    $label       = 'text-[0.6875rem] font-semibold uppercase tracking-wide text-muted';
    $fileSize    = \App\Support\FileSize::format(...);
    $dotTone     = ['copyedit_sent' => 'bg-ok', 'copyedit_author_responded' => 'bg-ok', 'copyedit_revision_sent' => 'bg-gold'];
    $tiles       = ['info' => 'bg-info-soft text-info', 'ok' => 'bg-ok-soft text-ok', 'gold' => 'bg-gold-soft text-gold-dark', 'warn' => 'bg-warn-soft text-warn'];
@endphp
<div>
    <section class="overflow-hidden rounded-xl border border-line-strong bg-white shadow-card" x-data="{ historyOpen: false, assignOpen: @js($canAssign && $errors->hasAny(['copyeditor_id', 'due_date', 'notes'])) }">
        <header class="flex items-center gap-3 px-4 pt-4">
            <span class="h-6 w-1 shrink-0 rounded-full bg-gold" aria-hidden="true"></span>
            <div class="min-w-0 flex-1">
                <h2 class="text-lg font-bold tracking-tight text-ink">Copy Editor</h2>
            </div>
            <x-button type="button" variant="outline" size="sm" class="shrink-0" x-on:click="historyOpen = true"><x-icon name="history" class="h-3.5 w-3.5" /> Riwayat <span class="rounded-full bg-sand px-1.5 text-[0.625rem] font-bold text-ink/70">{{ $copyHistory->count() }}</span></x-button>
            @if ($canAssign)
                <x-button type="button" variant="gold" size="sm" class="shrink-0" x-on:click="assignOpen = true">{{ $copyediting ? 'Ganti Copy Editor' : 'Tugaskan Copy Editor' }}</x-button>
            @endif
        </header>

        <div class="space-y-2.5 p-4">
            @if ($copyediting)
                <div class="overflow-hidden rounded-lg border border-line">
                    <dl class="grid divide-y divide-line sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x">
                        <div class="flex items-start gap-2.5 px-3 py-2">
                            <div class="min-w-0"><dt class="{{ $label }}">Copy Editor</dt><dd class="truncate text-sm font-semibold text-ink" title="{{ $copyediting->copyeditor->email }}">{{ $copyediting->copyeditor->name }}</dd></div>
                        </div>
                        <div class="flex items-start gap-2.5 px-3 py-2">
                            <div class="min-w-0"><dt class="{{ $label }}">Ditugaskan oleh</dt><dd class="truncate text-sm text-ink">{{ $copyediting->assigner->name }}</dd></div>
                        </div>
                        <div class="flex items-start gap-2.5 px-3 py-2">
                            <div class="min-w-0"><dt class="{{ $label }}">Tenggat</dt><dd class="text-sm text-ink"><x-due-badge :at="$copyediting->due_date" /></dd></div>
                        </div>
                        <div class="flex items-start gap-2.5 px-3 py-2">
                            <div class="min-w-0"><dt class="{{ $label }}">Status</dt><dd class="mt-0.5"><x-badge :tone="$statusTone[$copyediting->status] ?? 'neutral'">{{ $statusLabel[$copyediting->status] ?? $copyediting->status }}</x-badge></dd></div>
                        </div>
                    </dl>
                    @if ($copyediting->notes)
                        <div class="border-t border-line px-3 py-2.5">
                            <p class="{{ $label }}">Catatan penugasan</p>
                            <p class="mt-0.5 whitespace-pre-line text-sm text-ink/90">{{ $copyediting->notes }}</p>
                        </div>
                    @endif
                    @if ($locked)
                        <div class="border-t border-line px-3 py-2.5">
                            <p class="text-sm text-muted">Copy Editor tidak bisa diganti karena hasil sunting sudah diunggah.</p>
                        </div>
                    @endif
                </div>
            @else
                <p class="rounded-lg border border-line px-3 py-2.5 text-sm text-muted">Belum ada Copy Editor.@unless ($canAssign) Section Editor atau EIC akan menugaskannya.@endunless</p>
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
            @if (collect($fileGroups)->contains(fn ($g) => $g[2]->isNotEmpty()))
                <ul class="divide-y divide-line overflow-hidden rounded-lg border border-line-strong bg-white">
                    @foreach ($fileGroups as [$heading, $caption, $group, $tone])
                        @foreach ($group as $file)
                            <li><x-file-card :name="$file->file_name" :url="route('journal.editorial.copyediting.files.download', [$journal, $submission, $file])"
                                             :caption="$heading.' · '.$caption" :size="$fileSize($file->file_size ?? 0)" /></li>
                        @endforeach
                    @endforeach
                </ul>
            @endif

            @if ($copyediting?->copyeditor_notes)
                <x-comment-card :name="$copyediting->copyeditor?->name ?? 'Copy Editor'" role="Copy Editor" tone="info" :at="$copyediting->sent_to_author_at ? \App\Support\Wita::format($copyediting->sent_to_author_at) : null">{{ $copyediting->copyeditor_notes }}</x-comment-card>
            @endif

            @if ($copyediting?->author_response)
                @php $approved = $copyediting->author_response === 'approved'; @endphp
                <x-comment-card :name="$submission->author->name" role="Author" tone="gold" :at="\App\Support\Wita::format($copyediting->author_responded_at)"><span class="block font-semibold {{ $approved ? 'text-ok' : 'text-warn' }}">{{ $approved ? 'Menyetujui hasil sunting' : 'Meminta perbaikan' }}</span>@if ($copyediting->author_response_notes){{ $copyediting->author_response_notes }}@endif</x-comment-card>
            @endif

            @if ($copyediting && $copyPhase !== \App\Models\Copyediting::PHASE_COMPLETED)
                <div class="flex flex-wrap items-center justify-between gap-2.5 rounded-lg border border-line px-3 py-2.5 text-sm">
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
            <x-form-modal model="assignOpen" :title="$copyediting ? 'Ganti Copy Editor' : 'Tugaskan Copy Editor'" :action="route('journal.editorial.copyediting.assign', [$journal, $submission])" :submit="$copyediting ? 'Simpan penugasan' : 'Tugaskan'">
                @if (count($copyEditors) === 0)
                    <x-alert type="warning">Belum ada Copy Editor aktif di jurnal ini. Admin Jurnal dapat menambahkannya di Pengguna &amp; Peran.</x-alert>
                @endif
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-select size="compact" name="copyeditor_id" label="Copy Editor" required :options="$copyEditors" :value="old('copyeditor_id', $copyediting?->copyeditor_id)" placeholder="Pilih Copy Editor" />
                    <x-input size="compact" type="date" name="due_date" label="Tenggat" :value="old('due_date', $copyediting?->due_date?->format('Y-m-d'))" hint="Kosong = bawaan tahap." />
                </div>
                <x-textarea size="compact" name="notes" label="Catatan untuk Copy Editor" rows="2" maxlength="2000" :value="old('notes', $copyediting?->notes)" />
            </x-form-modal>
        @endif

        <x-side-panel model="historyOpen" title="Riwayat copyediting" readonly width="max-w-xl">
            @if ($copyHistory->isEmpty())
                <p class="text-xs text-muted">Belum ada riwayat.</p>
            @else
                <ol>
                    @foreach ($copyHistory->reverse() as $log)
                        <li class="relative pb-4 pl-6 last:pb-0">
                            @unless ($loop->last)
                                <span class="absolute bottom-0 left-[0.3125rem] top-3 w-px bg-line-strong" aria-hidden="true"></span>
                            @endunless
                            <span class="absolute left-0 top-1.5 h-[0.6875rem] w-[0.6875rem] rounded-full {{ $dotTone[$log->action] ?? 'bg-info' }}" aria-hidden="true"></span>
                            <p class="text-xs font-bold text-ink">{{ $copyActions[$log->action] ?? $log->action }}</p>
                            @if ($log->description)
                                <p class="whitespace-pre-line text-xs text-ink/80">{{ $log->description }}</p>
                            @endif
                            <p class="text-xs text-muted">{{ $log->user?->name ?? 'Sistem' }} · {{ \App\Support\Wita::format($log->created_at) }}</p>
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-side-panel>
    </section>
</div>
