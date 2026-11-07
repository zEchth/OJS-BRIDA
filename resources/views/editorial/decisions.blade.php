{{-- editorial/decisions.blade.php -- Menunggu Keputusan EIC: naskah `awaiting_decision`. --}}
@php
    $url   = fn (array $except = []) => route('journal.editorial.decisions', [$journal] + array_diff_key(array_filter(['q' => $search, 'seksi' => $section?->id, 'terlambat' => $overdue ? 1 : null]), array_flip($except)));
    $chips = array_values(array_filter([
        $search !== '' ? ['label' => 'Cari: '.$search, 'url' => $url(['q'])] : null,
        $section       ? ['label' => 'Seksi: '.$section->name, 'url' => $url(['seksi'])] : null,
        $overdue       ? ['label' => 'Terlambat', 'url' => $url(['terlambat'])] : null,
    ]));
@endphp
<x-layouts.app title="Menunggu Keputusan" heading="Menunggu Keputusan">
    <x-panel>
        <form method="GET" action="{{ route('journal.editorial.decisions', $journal) }}" class="flex flex-wrap items-end gap-3 border-b border-line p-5">
            <x-search-field class="flex-1 basis-64" placeholder="Cari judul atau ID (mis. BR-12)..." />
            <div class="w-full sm:w-56">
                <x-select name="seksi" label="Seksi" :options="$sections" :value="$section?->id" placeholder="Semua seksi" />
            </div>
            <label class="flex items-center gap-2 pb-2.5 text-sm font-semibold text-ink">
                <input type="checkbox" name="terlambat" value="1" @checked($overdue) class="rounded border-control text-gold focus:ring-gold/30">
                Hanya yang terlambat
            </label>
            <x-button type="submit" variant="outline">Terapkan</x-button>
        </form>

        @if (count($chips) > 0)
            <x-filter-chips :chips="$chips" :clear-url="route('journal.editorial.decisions', $journal)" class="border-b border-line px-5 py-3" />
        @endif

        @if ($submissions->isEmpty())
            <div class="p-5">
                @if (count($chips) > 0)
                    <x-empty-state title="Tidak ada naskah yang cocok" icon="search-x">
                        Coba ubah atau hapus filter.
                    </x-empty-state>
                @else
                    <x-empty-state title="Tidak ada naskah menunggu keputusan" icon="check-circle">
                        Naskah yang sudah direkomendasikan Section Editor akan muncul di sini.
                    </x-empty-state>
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
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Rekomendasi</th>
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
                            <span class="text-xs text-muted">{{ $submission->manuscriptType->name }}</span>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 md:hidden"><x-due-badge :at="$submission->due_at" /><span class="text-xs text-muted">{{ $submission->author->name }} · {{ $submission->section->name }}</span></div></td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink/80">{{ $submission->author->name }}</td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink/80">{{ $submission->section->name }}</td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink/80">{{ $submission->sectionEditor?->name ?? '-' }}</td>
                        <td class="hidden md:table-cell whitespace-nowrap px-5 py-4 text-ink/80">{{ ['accept' => 'Terima', 'minor_revision' => 'Revisi minor', 'major_revision' => 'Revisi major', 'reject' => 'Tolak'][$submission->recommendations->first()?->recommendation] ?? 'Belum ada' }}</td>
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
