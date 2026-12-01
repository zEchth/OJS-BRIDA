{{-- copyeditor/index.blade.php -- Daftar tugas copyediting milik Copy Editor di jurnal URL.
     Tab Selesai = filter completed: di tab itu dropdown dan chip filter disembunyikan, pencarian tetap di tab Selesai. --}}
@php
    $onCompletedTab = $filter === 'completed';
    $tabFilter      = $onCompletedTab ? ['filter' => 'completed'] : [];
    $tabUrl         = route('journal.copyediting.index', [$journal] + $tabFilter);
    $url            = fn (array $except = []) => route('journal.copyediting.index', [$journal] + array_diff_key(array_filter(['q' => $search, 'filter' => $filter]), array_flip($except)));
    $chips          = array_values(array_filter([
        $search !== '' ? ['label' => 'Cari: '.$search, 'url' => $url(['q'])] : null,
        $filter && ! $onCompletedTab ? ['label' => 'Filter: '.$filters[$filter], 'url' => $url(['filter'])] : null,
    ]));
    $statusLabel = ['assigned' => 'Baru ditugaskan', 'in_progress' => 'Dikerjakan', 'completed' => 'Selesai'];
    $statusTone  = ['assigned' => 'warn', 'in_progress' => 'gold', 'completed' => 'ok'];
@endphp
<x-layouts.app :title="$filter === 'completed' ? 'Selesai' : 'Penugasan'" :heading="$filter === 'completed' ? 'Selesai' : 'Penugasan'">
    <x-copy-editor-tabs :journal="$journal" :active="$filter === 'completed' ? 'completed' : 'tasks'" :stats="$stats" />

    <x-panel title="{{ $onCompletedTab ? 'Tugas selesai' : 'Tugas copyediting' }}">
        <x-table-toolbar>
            <form method="GET" data-auto-submit action="{{ route('journal.copyediting.index', $journal) }}" class="flex flex-wrap items-end gap-3">
                <x-search-field size="compact" class="flex-1 basis-64 border-line-strong!" placeholder="Cari judul atau ID (mis. BR-12)..." />
                @if ($onCompletedTab)
                    <input type="hidden" name="filter" value="completed">
                @else
                    <div class="w-full sm:w-48">
                        <x-select size="compact" name="filter" aria-label="Filter" class="border-line-strong!" :options="array_diff_key($filters, ['completed' => true])" :value="$filter" placeholder="Semua yang berjalan" />
                    </div>
                @endif
            </form>

            <x-filter-chips :chips="$chips" :clear-url="$tabUrl" class="mt-3" />
        </x-table-toolbar>

        @if ($tasks->isEmpty())
            <div class="p-5">
                @if (count($chips) > 0)
                    <x-empty-state title="Tidak ada tugas yang cocok" icon="search-x">Coba ubah atau hapus filter.</x-empty-state>
                @elseif ($onCompletedTab)
                    <x-empty-state title="Belum ada tugas selesai" icon="file-pen">Tugas copyediting yang sudah Anda kirim ke author akan muncul di sini.</x-empty-state>
                @else
                    <x-empty-state title="Belum ada penugasan" icon="file-pen">Naskah yang ditugaskan kepada Anda untuk disunting akan muncul di sini.</x-empty-state>
                @endif
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">ID</th>
                        <th scope="col" class="px-5 py-3">Judul</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Author</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Status</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Tenggat</th>
                    </tr>
                </x-slot:head>

                @foreach ($tasks as $task)
                    @php $submission = $task->submission; @endphp
                    <tr>
                        <td class="relative whitespace-nowrap px-5 py-4">
                            @unless ($task->isCompleted())<x-due-flag :at="$task->due_date" />@endunless
                            <x-submission-id :id="$submission->id" />
                        </td>
                        <td class="max-w-sm px-5 py-4">
                            <a href="{{ route('journal.copyediting.show', [$journal, $submission]) }}" class="line-clamp-2 font-medium text-ink hover:underline" title="{{ $submission->display_title }}">{{ $submission->display_title }}</a>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 md:hidden">
                                <x-badge :tone="$statusTone[$task->status]">{{ $statusLabel[$task->status] }}</x-badge>
                                <x-due-badge :at="$task->isCompleted() ? null : $task->due_date" />
                            </div>
                        </td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink-soft">{{ $submission->author->name }}</td>
                        <td class="hidden md:table-cell px-5 py-4"><x-badge :tone="$statusTone[$task->status]">{{ $statusLabel[$task->status] }}</x-badge></td>
                        <td class="hidden md:table-cell whitespace-nowrap px-5 py-4"><x-due-badge :at="$task->isCompleted() ? null : $task->due_date" /></td>
                    </tr>
                @endforeach
            </x-table>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm text-muted">
                <span>Menampilkan {{ $tasks->firstItem() }}–{{ $tasks->lastItem() }} dari {{ $tasks->total() }}</span>
                {{ $tasks->links() }}
            </div>
        @endif
    </x-panel>
</x-layouts.app>
