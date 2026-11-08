{{-- editorial/partials/copyediting-panel.blade.php
     Isi tab Copyediting di halaman detail naskah (menggantikan "Proses review" saat naskah di copyediting).
     Butuh: $copyeditingPanel (App\Support\CopyeditingPanel::for), $journal, $submission. --}}
@php
    ['copyediting' => $copyediting, 'canAssign' => $canAssign, 'locked' => $locked, 'copyEditors' => $copyEditors, 'history' => $copyHistory, 'actions' => $copyActions, 'files' => $copyFiles, 'canClose' => $canClose, 'phase' => $copyPhase] = $copyeditingPanel;
    $statusLabel = ['assigned' => 'Ditugaskan', 'in_progress' => 'Dikerjakan', 'completed' => 'Selesai'];
    $label       = 'text-[10px] font-semibold uppercase tracking-wide text-muted';
@endphp
<div class="grid items-start gap-3 xl:grid-cols-3">
    <x-panel class="xl:col-span-2" title="Copy Editor" icon="file-pen">
        <div class="space-y-2 px-3 py-2.5 text-xs">
            @if ($copyediting)
                <dl class="grid gap-x-3 gap-y-1.5 sm:grid-cols-2 lg:grid-cols-4">
                    <div><dt class="{{ $label }}">Copy Editor</dt><dd class="truncate text-xs font-semibold text-ink" title="{{ $copyediting->copyeditor->email }}">{{ $copyediting->copyeditor->name }}</dd></div>
                    <div><dt class="{{ $label }}">Ditugaskan oleh</dt><dd class="truncate text-xs text-ink/80">{{ $copyediting->assigner->name }}</dd></div>
                    <div><dt class="{{ $label }}">Tenggat</dt><dd class="flex flex-wrap items-center gap-2">
                        <x-due-badge :at="$copyediting->due_date" />
                        @if ($copyediting->due_date && in_array($copyediting->status, ['assigned', 'in_progress'], true))
                            @include('editorial.partials.extend-deadline', ['target' => 'copyediting', 'current' => $copyediting->due_date, 'label' => 'copyediting', 'review' => null])
                        @endif
                    </dd></div>
                    <div><dt class="{{ $label }}">Status</dt><dd class="text-xs text-ink/80">{{ $statusLabel[$copyediting->status] ?? $copyediting->status }}</dd></div>
                </dl>
                @if ($copyediting->notes)
                    <div class="rounded-md bg-sand/70 px-2.5 py-1.5">
                        <p class="{{ $label }}">Catatan penugasan</p>
                        <p class="whitespace-pre-line text-ink/80">{{ $copyediting->notes }}</p>
                    </div>
                @endif
            @else
                <p class="text-muted">Belum ada Copy Editor. {{ $canAssign ? 'Pilih Copy Editor di formulir di bawah.' : 'Section Editor atau EIC akan menugaskannya.' }}</p>
            @endif

            @if ($locked)
                <p class="flex items-center gap-1.5 text-muted"><x-icon name="lock" class="h-3.5 w-3.5" /> Copy Editor tidak bisa diganti karena hasil sunting sudah diunggah.</p>
            @endif
        </div>

        @if ($copyFiles->isNotEmpty() || $copyediting?->copyeditor_notes)
            @php
                $correctionVersion = \App\Models\SubmissionFile::COPYEDIT_CORRECTION_VERSION;
                $sent            = $copyediting?->sent_to_author_at !== null;
                $sentFiles       = $copyFiles->where('version_number', '!=', $correctionVersion)->filter(fn () => $sent);
                $draftFiles      = $copyFiles->where('version_number', '!=', $correctionVersion)->reject(fn () => $sent);
                $correctionFiles = $copyFiles->where('version_number', $correctionVersion);
                $fileLink        = fn ($file) => '<a href="'.e(route('journal.editorial.copyediting.files.download', [$journal, $submission, $file])).'" class="font-semibold text-ink underline decoration-gold underline-offset-2">'.e($file->file_name).'</a>';
            @endphp
            <div class="space-y-1.5 border-t border-line px-3 py-2 text-xs">
                @foreach ([
                    ['Hasil sunting · dikirim ke author '.($copyediting?->sent_to_author_at ? \App\Support\Wita::format($copyediting->sent_to_author_at) : ''), $sentFiles],
                    ['Berkas perbaikan'.($copyediting?->revision_sent_at ? ' · dikirim ke Section Editor dan author '.\App\Support\Wita::format($copyediting->revision_sent_at) : ' · belum dikirim'), $correctionFiles],
                    ['Draf Copy Editor · belum dikirim ke author', $draftFiles],
                ] as [$heading, $group])
                    @if ($group->isNotEmpty())
                        <div>
                            <p class="{{ $label }}">{{ $heading }}</p>
                            <ul class="divide-y divide-line">
                                @foreach ($group as $file)<li class="py-0.5">{!! $fileLink($file) !!}</li>@endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
                @if ($copyediting?->copyeditor_notes)
                    <div class="rounded-md bg-sand/70 px-2.5 py-1.5"><p class="{{ $label }}">Catatan Copy Editor untuk author</p><p class="whitespace-pre-line text-ink/80">{{ $copyediting->copyeditor_notes }}</p></div>
                @endif
            </div>
        @endif

        @if ($copyediting?->author_response)
            <div class="border-t border-line px-3 py-2 text-xs">
                <p class="{{ $label }}">Jawaban author · {{ \App\Support\Wita::format($copyediting->author_responded_at) }}</p>
                <p class="mt-0.5 text-sm font-semibold {{ $copyediting->author_response === 'approved' ? 'text-ok' : 'text-warn' }}">{{ $copyediting->author_response === 'approved' ? 'Menyetujui hasil sunting' : 'Meminta perbaikan' }}</p>
                @if ($copyediting->author_response_notes)
                    <div class="mt-1.5 rounded-md bg-sand/70 px-2.5 py-1.5"><p class="whitespace-pre-line text-ink/80">{{ $copyediting->author_response_notes }}</p></div>
                @endif
            </div>
        @endif

        @if ($copyediting && $copyPhase !== \App\Models\Copyediting::PHASE_COMPLETED)
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line bg-sand/40 px-3 py-2 text-xs">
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

        @if ($canAssign)
            <form method="POST" action="{{ route('journal.editorial.copyediting.assign', [$journal, $submission]) }}" class="space-y-2 border-t border-line bg-sand/40 px-3 py-2.5">
                @csrf
                <h3 class="text-xs font-bold text-ink">{{ $copyediting ? 'Ganti Copy Editor' : 'Tugaskan Copy Editor' }}</h3>
                @if (count($copyEditors) === 0)
                    <x-alert type="warning">Belum ada Copy Editor aktif di jurnal ini. Admin Jurnal dapat menambahkannya di Pengguna &amp; Peran.</x-alert>
                @endif
                <div class="grid gap-2 sm:grid-cols-2">
                    <x-select size="compact" name="copyeditor_id" label="Copy Editor" required :options="$copyEditors" :value="old('copyeditor_id', $copyediting?->copyeditor_id)" placeholder="Pilih Copy Editor" />
                    <x-input size="compact" type="date" name="due_date" label="Tenggat" :value="old('due_date', $copyediting?->due_date?->format('Y-m-d'))" hint="Kosong = bawaan tahap." />
                </div>
                <x-textarea size="compact" name="notes" label="Catatan untuk Copy Editor" rows="1" maxlength="2000" :value="old('notes', $copyediting?->notes)" />
                <x-button type="submit" variant="gold" size="sm" :disabled="count($copyEditors) === 0">{{ $copyediting ? 'Simpan penugasan' : 'Tugaskan' }}</x-button>
            </form>
        @endif
    </x-panel>

    <x-panel title="Utas Copyediting" icon="messages-square">
        @if ($copyHistory->isEmpty())
            <p class="px-3 py-2.5 text-xs text-muted">Belum ada aktivitas.</p>
        @else
            <ol class="max-h-64 divide-y divide-line overflow-y-auto">
                @foreach ($copyHistory as $log)
                    <li class="px-3 py-1.5 text-[11px] leading-snug">
                        <p class="font-semibold text-ink">{{ $copyActions[$log->action] ?? $log->action }}@if ($log->description) <span class="font-normal text-ink/80">· {{ $log->description }}</span>@endif</p>
                        <p class="text-muted">{{ $log->user?->name }} · {{ \App\Support\Wita::format($log->created_at) }}</p>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-panel>
</div>
