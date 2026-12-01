{{-- editorial/assigned-index.blade.php -- Naskah Saya untuk Section Editor: naskah yang ditugaskan kepadanya. --}}
@php
    $url   = fn (array $except = []) => route('journal.editorial.assigned.index', [$journal] + array_diff_key(array_filter(['q' => $search, 'filter' => $filter]), array_flip($except)));
    $chips = array_values(array_filter([
        $search !== '' ? ['label' => 'Cari: '.$search, 'url' => $url(['q'])] : null,
        $filter        ? ['label' => 'Filter: '.$filters[$filter], 'url' => $url(['filter'])] : null,
    ]));
@endphp
@php $listName = $filter === 'production' ? 'Production' : 'Semua naskah'; @endphp

<x-layouts.app :title="$listName" :heading="$listName">
    <x-section-editor-submission-tabs :journal="$journal" :active="$filter === 'production' ? 'production' : 'all'" :stats="$stats" />

    <x-panel title="Naskah ditugaskan">
        <x-table-toolbar>
            <form method="GET" data-auto-submit action="{{ route('journal.editorial.assigned.index', $journal) }}" class="flex flex-wrap items-end gap-3">
                <x-search-field size="compact" class="flex-1 basis-64 border-line-strong!" placeholder="Cari judul atau ID (mis. BR-12)..." />
                <div class="w-full sm:w-52">
                    <x-select size="compact" name="filter" aria-label="Filter" class="border-line-strong!" :options="$filters" :value="$filter" placeholder="Semua naskah" />
                </div>
            </form>

            <x-filter-chips :chips="$chips" :clear-url="route('journal.editorial.assigned.index', $journal)" class="mt-3" />
        </x-table-toolbar>

        @if ($submissions->isEmpty())
            <div class="p-5">
                @if (count($chips) > 0)
                    <x-empty-state title="Tidak ada naskah yang cocok" icon="search-x">Coba ubah atau hapus pencarian.</x-empty-state>
                @else
                    <x-empty-state title="Belum ada naskah yang ditugaskan" icon="file-text">Naskah yang diteruskan EIC kepada Anda akan muncul di sini.</x-empty-state>
                @endif
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">ID</th>
                        <th scope="col" class="px-5 py-3">Judul</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Author</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Seksi</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Status</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Tenggat</th>
                    </tr>
                </x-slot:head>

                @foreach ($submissions as $submission)
                    <tr>
                        <td class="relative whitespace-nowrap px-5 py-4">
                            <x-due-flag :at="$submission->due_at" />
                            <x-submission-id :id="$submission->id" />
                        </td>
                        <td class="max-w-sm px-5 py-4">
                            <a href="{{ route('journal.editorial.assigned.show', [$journal, $submission]) }}" class="line-clamp-2 font-medium text-ink hover:underline" title="{{ $submission->display_title }}">{{ $submission->display_title }}</a>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 md:hidden"><x-status-badge :status="$submission->status->value" />@if (in_array($submission->id, $readyIds, true))<x-badge tone="ok">Siap dievaluasi</x-badge>@endif<x-due-badge :at="$submission->due_at" /><span class="text-xs text-muted">{{ $submission->author->name }}</span></div></td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink-soft">{{ $submission->author->name }}</td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink-soft">{{ $submission->section->name }}</td>
                        <td class="hidden md:table-cell px-5 py-4">
                            <x-status-badge :status="$submission->status->value" />
                            @if (in_array($submission->id, $readyIds, true))
                                <x-badge tone="ok" class="mt-1">Siap dievaluasi</x-badge>
                            @endif
                        </td>
                        <td class="hidden md:table-cell whitespace-nowrap px-5 py-4"><x-due-badge :at="$submission->due_at" /></td>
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
