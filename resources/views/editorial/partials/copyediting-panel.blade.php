{{-- editorial/partials/copyediting-panel.blade.php
     Bagian Copyediting di halaman detail naskah (menggantikan "Proses review" saat naskah di copyediting).
     Butuh: $copyeditingPanel (App\Support\CopyeditingPanel::for), $journal, $submission. --}}
@php
    ['copyediting' => $copyediting, 'canAssign' => $canAssign, 'locked' => $locked, 'copyEditors' => $copyEditors, 'history' => $copyHistory, 'actions' => $copyActions] = $copyeditingPanel;
    $assignRoute = route('journal.editorial.copyediting.assign', [$journal, $submission]);
    $statusLabel = ['assigned' => 'Ditugaskan', 'in_progress' => 'Dikerjakan', 'completed' => 'Selesai'];
@endphp
<div class="grid items-start gap-6 xl:grid-cols-3">
    <div class="space-y-6 xl:col-span-2">
        <x-panel title="Copy Editor" icon="file-pen">
            <div class="space-y-4 p-5 text-sm">
                @if ($copyediting)
                    <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2">
                        <div><dt class="text-xs text-muted">Copy Editor</dt><dd class="font-semibold text-ink">{{ $copyediting->copyeditor->name }}</dd></div>
                        <div><dt class="text-xs text-muted">Ditugaskan oleh</dt><dd class="text-ink/80">{{ $copyediting->assigner->name }}</dd></div>
                        <div><dt class="text-xs text-muted">Tenggat</dt><dd><x-due-badge :at="$copyediting->due_date" /></dd></div>
                        <div><dt class="text-xs text-muted">Status</dt><dd class="text-ink/80">{{ $statusLabel[$copyediting->status] ?? $copyediting->status }}</dd></div>
                    </dl>
                    @if ($copyediting->notes)
                        <div>
                            <p class="text-xs text-muted">Catatan penugasan</p>
                            <p class="mt-1 whitespace-pre-line text-ink/80">{{ $copyediting->notes }}</p>
                        </div>
                    @endif
                @else
                    <x-empty-state title="Belum ada Copy Editor" icon="file-pen">
                        {{ $canAssign ? 'Pilih Copy Editor di formulir di bawah.' : 'Section Editor atau EIC akan menugaskan Copy Editor.' }}
                    </x-empty-state>
                @endif

                @if ($locked)
                    <x-alert type="info">Copy Editor tidak bisa diganti karena hasil sunting sudah diunggah.</x-alert>
                @endif
            </div>
        </x-panel>

        @if ($canAssign)
            <x-panel :title="$copyediting ? 'Ganti Copy Editor' : 'Tugaskan Copy Editor'" icon="users">
                <form method="POST" action="{{ $assignRoute }}" class="space-y-4 p-5">
                    @csrf
                    @if (count($copyEditors) === 0)
                        <x-alert type="warning">Belum ada Copy Editor aktif di jurnal ini. Admin Jurnal dapat menambahkannya di Pengguna &amp; Peran.</x-alert>
                    @endif
                    <x-select name="copyeditor_id" label="Copy Editor" required :options="$copyEditors" :value="old('copyeditor_id', $copyediting?->copyeditor_id)" placeholder="Pilih Copy Editor" />
                    <x-input type="date" name="due_date" label="Tenggat" :value="old('due_date', $copyediting?->due_date?->format('Y-m-d'))" hint="Kosongkan untuk memakai tenggat bawaan tahap Copyediting jurnal." />
                    <x-textarea name="notes" label="Catatan untuk Copy Editor" rows="3" maxlength="2000" :value="old('notes', $copyediting?->notes)" />
                    <x-button type="submit" variant="gold" :disabled="count($copyEditors) === 0">{{ $copyediting ? 'Simpan penugasan' : 'Tugaskan' }}</x-button>
                </form>
            </x-panel>
        @endif
    </div>

    <x-panel title="Utas Copyediting" icon="messages-square" subtitle="Penugasan, hasil sunting, dan jawaban author">
        @if ($copyHistory->isEmpty())
            <p class="p-5 text-sm text-muted">Belum ada aktivitas.</p>
        @else
            <ol class="divide-y divide-line">
                @foreach ($copyHistory as $log)
                    <li class="px-5 py-3 text-sm">
                        <p class="font-semibold text-ink">{{ $copyActions[$log->action] ?? $log->action }}</p>
                        @if ($log->description)<p class="text-ink/80">{{ $log->description }}</p>@endif
                        <p class="text-xs text-muted">{{ $log->user?->name }} · {{ \App\Support\Wita::format($log->created_at) }}</p>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-panel>
</div>
