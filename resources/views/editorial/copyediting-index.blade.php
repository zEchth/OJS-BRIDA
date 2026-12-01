{{-- editorial/copyediting-index.blade.php -- Copyediting untuk EIC (seluruh jurnal) dan Section Editor (yang ditugaskan). --}}
<x-layouts.app title="Copyediting" heading="Copyediting">
    <x-section-editor-submission-tabs :journal="$journal" active="copyediting" yield-to-eic />
    <x-eic-submission-tabs :journal="$journal" active="copyediting" />

    <x-panel title="Naskah copyediting">
        <x-table-toolbar>
            <form method="GET" data-auto-submit action="{{ route('journal.editorial.copyediting.index', $journal) }}" class="flex flex-wrap items-end gap-3">
                <x-search-field size="compact" class="flex-1 basis-64 border-line-strong!" placeholder="Cari judul atau ID (mis. BR-12)..." />
            </form>
        </x-table-toolbar>

        @if ($submissions->isEmpty())
            <div class="p-5">
                @if ($search !== '')
                    <x-empty-state title="Tidak ada naskah yang cocok" icon="search-x">Coba ubah pencarian.</x-empty-state>
                @else
                    <x-empty-state title="Belum ada naskah di tahap copyediting" icon="file-pen">Naskah yang diterima EIC akan muncul di sini untuk ditugaskan ke Copy Editor.</x-empty-state>
                @endif
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">ID</th>
                        <th scope="col" class="px-5 py-3">Judul</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Author</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Section Editor</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Copy Editor</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Tenggat</th>
                    </tr>
                </x-slot:head>

                @foreach ($submissions as $submission)
                    <tr>
                        <td class="relative whitespace-nowrap px-5 py-4">
                            <x-due-flag :at="$submission->copyediting?->due_date ?? $submission->due_at" />
                            <x-submission-id :id="$submission->id" />
                        </td>
                        <td class="max-w-sm px-5 py-4">
                            <a href="{{ auth()->user()->can('viewAsEditor', $submission) ? route('journal.editorial.submissions.show', [$journal, $submission]) : route('journal.editorial.assigned.show', [$journal, $submission]) }}" class="line-clamp-2 font-medium text-ink hover:underline" title="{{ $submission->display_title }}">{{ $submission->display_title }}</a>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 md:hidden">
                                @if ($submission->copyediting)
                                    <x-badge tone="navy">{{ $submission->copyediting->copyeditor->name }}</x-badge>
                                @else
                                    <x-badge tone="warn">Belum ada Copy Editor</x-badge>
                                @endif
                                <span class="text-xs text-muted">{{ $submission->author->name }}</span>
                            </div>
                        </td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink-soft">{{ $submission->author->name }}</td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink-soft">{{ $submission->sectionEditor?->name ?? '-' }}</td>
                        <td class="hidden md:table-cell px-5 py-4">
                            @if ($submission->copyediting)
                                <span class="text-ink-soft">{{ $submission->copyediting->copyeditor->name }}</span>
                            @else
                                <x-badge tone="warn">Belum ditugaskan</x-badge>
                            @endif
                        </td>
                        <td class="hidden md:table-cell whitespace-nowrap px-5 py-4"><x-due-badge :at="$submission->copyediting?->due_date ?? $submission->due_at" /></td>
                    </tr>
                @endforeach
            </x-table>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm text-muted">
                <span>Menampilkan {{ $submissions->firstItem() }}–{{ $submissions->lastItem() }} dari {{ $submissions->total() }}</span>
                {{ $submissions->links() }}
            </div>
        @endif
    </x-panel>
</x-layouts.app>
