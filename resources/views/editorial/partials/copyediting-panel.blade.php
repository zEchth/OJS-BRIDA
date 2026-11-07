{{-- editorial/partials/copyediting-panel.blade.php
     Isi tab Copyediting di halaman detail naskah (menggantikan "Proses review" saat naskah di copyediting).
     Butuh: $copyeditingPanel (App\Support\CopyeditingPanel::for), $journal, $submission. --}}
@php
    ['copyediting' => $copyediting, 'canAssign' => $canAssign, 'locked' => $locked, 'copyEditors' => $copyEditors, 'history' => $copyHistory, 'actions' => $copyActions] = $copyeditingPanel;
    $statusLabel = ['assigned' => 'Ditugaskan', 'in_progress' => 'Dikerjakan', 'completed' => 'Selesai'];
    $label       = 'text-[11px] font-semibold uppercase tracking-wide text-muted';
@endphp
<div class="grid items-start gap-4 xl:grid-cols-3">
    <x-panel class="xl:col-span-2" title="Copy Editor" icon="file-pen">
        <div class="space-y-3 p-4 text-xs">
            @if ($copyediting)
                <dl class="grid gap-x-4 gap-y-2 sm:grid-cols-2 lg:grid-cols-4">
                    <div><dt class="{{ $label }}">Copy Editor</dt><dd class="mt-0.5 truncate text-sm font-semibold text-ink" title="{{ $copyediting->copyeditor->email }}">{{ $copyediting->copyeditor->name }}</dd></div>
                    <div><dt class="{{ $label }}">Ditugaskan oleh</dt><dd class="mt-0.5 truncate text-sm text-ink/80">{{ $copyediting->assigner->name }}</dd></div>
                    <div><dt class="{{ $label }}">Tenggat</dt><dd class="mt-0.5"><x-due-badge :at="$copyediting->due_date" /></dd></div>
                    <div><dt class="{{ $label }}">Status</dt><dd class="mt-0.5 text-sm text-ink/80">{{ $statusLabel[$copyediting->status] ?? $copyediting->status }}</dd></div>
                </dl>
                @if ($copyediting->notes)
                    <div class="rounded-md bg-sand/70 px-3 py-2">
                        <p class="{{ $label }}">Catatan penugasan</p>
                        <p class="mt-0.5 whitespace-pre-line text-ink/80">{{ $copyediting->notes }}</p>
                    </div>
                @endif
            @else
                <p class="text-muted">Belum ada Copy Editor. {{ $canAssign ? 'Pilih Copy Editor di formulir di bawah.' : 'Section Editor atau EIC akan menugaskannya.' }}</p>
            @endif

            @if ($locked)
                <p class="flex items-center gap-1.5 text-muted"><x-icon name="lock" class="h-3.5 w-3.5" /> Copy Editor tidak bisa diganti karena hasil sunting sudah diunggah.</p>
            @endif
        </div>

        @if ($canAssign)
            <form method="POST" action="{{ route('journal.editorial.copyediting.assign', [$journal, $submission]) }}" class="space-y-3 border-t border-line bg-sand/40 p-4">
                @csrf
                <h3 class="text-sm font-bold text-ink">{{ $copyediting ? 'Ganti Copy Editor' : 'Tugaskan Copy Editor' }}</h3>
                @if (count($copyEditors) === 0)
                    <x-alert type="warning">Belum ada Copy Editor aktif di jurnal ini. Admin Jurnal dapat menambahkannya di Pengguna &amp; Peran.</x-alert>
                @endif
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-select name="copyeditor_id" label="Copy Editor" required :options="$copyEditors" :value="old('copyeditor_id', $copyediting?->copyeditor_id)" placeholder="Pilih Copy Editor" />
                    <x-input type="date" name="due_date" label="Tenggat" :value="old('due_date', $copyediting?->due_date?->format('Y-m-d'))" hint="Kosong = tenggat bawaan tahap." />
                </div>
                <x-textarea name="notes" label="Catatan untuk Copy Editor" rows="2" maxlength="2000" :value="old('notes', $copyediting?->notes)" />
                <x-button type="submit" variant="gold" size="sm" :disabled="count($copyEditors) === 0">{{ $copyediting ? 'Simpan penugasan' : 'Tugaskan' }}</x-button>
            </form>
        @endif
    </x-panel>

    <x-panel title="Utas Copyediting" icon="messages-square">
        @if ($copyHistory->isEmpty())
            <p class="p-4 text-xs text-muted">Belum ada aktivitas.</p>
        @else
            <ol class="divide-y divide-line">
                @foreach ($copyHistory as $log)
                    <li class="px-4 py-2.5 text-xs">
                        <p class="text-sm font-semibold text-ink">{{ $copyActions[$log->action] ?? $log->action }}</p>
                        @if ($log->description)<p class="text-ink/80">{{ $log->description }}</p>@endif
                        <p class="mt-0.5 text-muted">{{ $log->user?->name }} · {{ \App\Support\Wita::format($log->created_at) }}</p>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-panel>
</div>
