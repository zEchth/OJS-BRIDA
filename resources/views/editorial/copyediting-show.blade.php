{{-- editorial/copyediting-show.blade.php -- Penugasan Copy Editor untuk satu naskah (sisi editorial). --}}
<x-layouts.app title="Copyediting" heading="Copyediting">
    <x-slot:actions>
        <x-button :href="route('journal.editorial.copyediting.index', $journal)" variant="outline" size="sm">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
        </x-button>
    </x-slot:actions>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-panel title="Naskah" icon="file-text">
                <div class="space-y-2 p-5 text-sm">
                    <p class="flex items-center gap-2"><x-submission-id :id="$submission->id" /> <x-status-badge :status="$submission->status->value" /></p>
                    <p class="text-base font-semibold text-ink">{{ $submission->display_title }}</p>
                    <dl class="grid gap-x-6 gap-y-1 text-ink/80 sm:grid-cols-2">
                        <div><dt class="inline text-muted">Author:</dt> <dd class="inline">{{ $submission->author->name }}</dd></div>
                        <div><dt class="inline text-muted">Seksi:</dt> <dd class="inline">{{ $submission->section->name }}</dd></div>
                        <div><dt class="inline text-muted">Section Editor:</dt> <dd class="inline">{{ $submission->sectionEditor?->name ?? '-' }}</dd></div>
                        <div><dt class="inline text-muted">Jenis:</dt> <dd class="inline">{{ $submission->manuscriptType->name }}</dd></div>
                    </dl>
                </div>
            </x-panel>

            <x-panel title="Copy Editor" icon="file-pen">
                <div class="space-y-4 p-5 text-sm">
                    @if ($copyediting)
                        <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-2">
                            <div><dt class="text-xs text-muted">Copy Editor</dt><dd class="font-semibold text-ink">{{ $copyediting->copyeditor->name }}</dd></div>
                            <div><dt class="text-xs text-muted">Ditugaskan oleh</dt><dd class="text-ink/80">{{ $copyediting->assigner->name }}</dd></div>
                            <div><dt class="text-xs text-muted">Tenggat</dt><dd><x-due-badge :at="$copyediting->due_date" /></dd></div>
                            <div><dt class="text-xs text-muted">Status</dt><dd class="text-ink/80">{{ ['assigned' => 'Ditugaskan', 'in_progress' => 'Dikerjakan', 'completed' => 'Selesai'][$copyediting->status] ?? $copyediting->status }}</dd></div>
                        </dl>
                        @if ($copyediting->notes)
                            <div>
                                <p class="text-xs text-muted">Catatan penugasan</p>
                                <p class="mt-1 whitespace-pre-line text-ink/80">{{ $copyediting->notes }}</p>
                            </div>
                        @endif
                    @else
                        <x-empty-state title="Belum ada Copy Editor" icon="file-pen">Pilih Copy Editor di formulir di bawah.</x-empty-state>
                    @endif

                    @if ($locked)
                        <x-alert type="info">Copy Editor tidak bisa diganti karena hasil sunting sudah diunggah.</x-alert>
                    @endif
                </div>
            </x-panel>

            @if ($canAssign)
                <x-panel :title="$copyediting ? 'Ganti Copy Editor' : 'Tugaskan Copy Editor'" icon="users">
                    <form method="POST" action="{{ route('journal.editorial.copyediting.assign', [$journal, $submission]) }}" class="space-y-4 p-5">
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

        <div>
            <x-panel title="Riwayat Copyediting" icon="history">
                @if ($history->isEmpty())
                    <p class="p-5 text-sm text-muted">Belum ada aktivitas.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($history as $log)
                            <li class="px-5 py-3 text-sm">
                                <p class="font-semibold text-ink">{{ $actions[$log->action] ?? $log->action }}</p>
                                @if ($log->description)<p class="text-ink/80">{{ $log->description }}</p>@endif
                                <p class="text-xs text-muted">{{ $log->user?->name }} · {{ $log->created_at->translatedFormat('j M Y H:i') }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>
    </div>
</x-layouts.app>
