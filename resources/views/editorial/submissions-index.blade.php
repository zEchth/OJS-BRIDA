{{-- editorial/submissions-index.blade.php -- Semua Naskah: daftar baca-saja untuk EIC. --}}
@php
    $url   = fn (array $except = []) => route('journal.editorial.submissions.index', [$journal] + array_diff_key(array_filter(['q' => $search, 'status' => $status?->value, 'seksi' => $section?->id, 'terlambat' => $overdue ? 1 : null]), array_flip($except)));
    $chips = array_values(array_filter([
        $search !== '' ? ['label' => 'Cari: '.$search, 'url' => $url(['q'])] : null,
        $status        ? ['label' => 'Status: '.$status->label(), 'url' => $url(['status'])] : null,
        $section       ? ['label' => 'Seksi: '.$section->name, 'url' => $url(['seksi'])] : null,
        $overdue       ? ['label' => 'Terlambat', 'url' => $url(['terlambat'])] : null,
    ]));
@endphp
<x-layouts.app title="Semua naskah" heading="Semua naskah">
    <x-eic-submission-tabs :journal="$journal" active="all" />

    <x-panel title="Semua naskah">
        <x-table-toolbar>
            <form method="GET" data-auto-submit action="{{ route('journal.editorial.submissions.index', $journal) }}" class="flex flex-wrap items-end gap-3">
                <x-search-field size="compact" class="flex-1 basis-64 border-line-strong!" placeholder="Cari judul atau ID (mis. BR-12)..." />
                <div class="w-full sm:w-52">
                    <x-select size="compact" name="status" aria-label="Status" class="border-line-strong!" :options="$statusOptions" :value="$status?->value" placeholder="Semua status" />
                </div>
                <div class="w-full sm:w-52">
                    <x-select size="compact" name="seksi" aria-label="Seksi" class="border-line-strong!" :options="$sections" :value="$section?->id" placeholder="Semua seksi" />
                </div>
                <x-filter-toggle name="terlambat" label="Terlambat" :checked="$overdue" />
            </form>

            <x-filter-chips :chips="$chips" :clear-url="route('journal.editorial.submissions.index', $journal)" class="mt-3" />
        </x-table-toolbar>

        @if ($submissions->isEmpty())
            <div class="p-5">
                @if (count($chips) > 0)
                    <x-empty-state title="Tidak ada naskah yang cocok" icon="search-x">Coba ubah atau hapus filter.</x-empty-state>
                @else
                    <x-empty-state title="Belum ada naskah" icon="file-text">Naskah yang dikirim author akan tampil di sini.</x-empty-state>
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
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Section Editor</th>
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
                            <a href="{{ route('journal.editorial.submissions.show', [$journal, $submission]) }}" class="line-clamp-2 font-medium text-ink hover:underline" title="{{ $submission->display_title }}">{{ $submission->display_title }}</a>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 md:hidden"><x-status-badge :status="$submission->status->value" /><x-due-badge :at="$submission->due_at" /><span class="text-xs text-muted">{{ $submission->author->name }} · {{ $submission->section->name }}</span></div></td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink-soft">{{ $submission->author->name }}</td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink-soft">{{ $submission->section->name }}</td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink-soft">{{ $submission->sectionEditor?->name ?? '-' }}</td>
                        <td class="hidden md:table-cell px-5 py-4"><x-status-badge :status="$submission->status->value" /></td>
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
