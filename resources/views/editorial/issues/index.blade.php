{{-- editorial/issues/index.blade.php -- Menu Edisi untuk EIC: daftar edisi jurnal. --}}
@php
    $url   = fn (array $except = []) => route('journal.editorial.issues.index', [$journal] + array_diff_key(array_filter(['q' => $search, 'status' => $status]), array_flip($except)));
    $chips = array_values(array_filter([
        $search !== '' ? ['label' => 'Cari: '.$search, 'url' => $url(['q'])] : null,
        $status        ? ['label' => 'Status: '.$statuses[$status], 'url' => $url(['status'])] : null,
    ]));
@endphp
<x-layouts.app title="Edisi" heading="Edisi">
    <x-panel title="Daftar edisi">
        <x-slot:actions>
            <x-button type="button" variant="gold" size="sm" x-on:click="$dispatch('issue-modal', { mode: 'new' })"><x-icon name="plus" class="h-4 w-4" /> Edisi baru</x-button>
        </x-slot:actions>

        <x-table-toolbar>
            <form method="GET" data-auto-submit action="{{ route('journal.editorial.issues.index', $journal) }}" class="flex flex-wrap items-end gap-3">
                <x-search-field size="compact" class="flex-1 basis-64 border-line-strong!" placeholder="Cari volume, nomor, atau judul..." />
                <div class="w-full sm:w-48">
                    <x-select size="compact" name="status" aria-label="Status" class="border-line-strong!" :options="$statuses" :value="$status" placeholder="Semua (tanpa arsip)" />
                </div>
            </form>

            <x-filter-chips :chips="$chips" :clear-url="route('journal.editorial.issues.index', $journal)" class="mt-3" />
        </x-table-toolbar>

        @if ($issues->isEmpty())
            <div class="p-5">
                @if (count($chips) > 0)
                    <x-empty-state title="Tidak ada edisi yang cocok" icon="search-x">Coba ubah atau hapus filter.</x-empty-state>
                @else
                    <x-empty-state title="Belum ada edisi" icon="book-open">Buat edisi baru, lalu masukkan artikel yang sudah siap dijadwalkan.</x-empty-state>
                @endif
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">Edisi</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Judul</th>
                        <th scope="col" class="px-5 py-3">Artikel</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Terbit</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($issues as $issue)
                    <tr>
                        <td class="whitespace-nowrap px-5 py-3 font-semibold text-ink"><a href="{{ route('journal.editorial.issues.show', [$journal, $issue]) }}" class="hover:underline">{{ $issue->label() }}</a></td>
                        <td class="hidden md:table-cell max-w-xs truncate px-5 py-3 text-ink-soft" title="{{ $issue->title }}">{{ $issue->title ?: '-' }}</td>
                        <td class="px-5 py-3 tabular-nums text-ink-soft">{{ $issue->articles_count }}</td>
                        <td class="px-5 py-3"><x-badge :tone="$issue->statusTone()">{{ $issue->statusLabel() }}</x-badge></td>
                        <td class="hidden md:table-cell whitespace-nowrap px-5 py-3 text-ink-soft">{{ $issue->published_at ? \App\Support\Wita::format($issue->published_at) : '-' }}</td>
                        <td class="px-5 py-3">
                            <div class="flex items-center justify-end gap-1.5">
                                @can('update', $issue)
                                    <button type="button" title="Ubah edisi" aria-label="Ubah {{ $issue->label() }}"
                                            x-on:click="$dispatch('issue-modal', @js(['mode' => 'edit', 'action' => route('journal.editorial.issues.update', [$journal, $issue]), 'volume' => (string) $issue->volume, 'number' => (string) $issue->number, 'year' => (string) $issue->year, 'title' => (string) $issue->title, 'description' => (string) $issue->description]))"
                                            class="flex h-8 w-8 items-center justify-center rounded-md border border-line-strong text-ink transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50"><x-icon name="pen-line" class="h-4 w-4" /></button>
                                @endcan
                                @can('archive', $issue)
                                    <form method="POST" action="{{ route('journal.editorial.issues.archive', [$journal, $issue]) }}" data-confirm="Arsipkan {{ $issue->label() }}? Edisi arsip disembunyikan dari daftar utama.">
                                        @csrf
                                        <button type="submit" title="Arsipkan edisi" aria-label="Arsipkan {{ $issue->label() }}"
                                                class="flex h-8 w-8 items-center justify-center rounded-md border border-line-strong text-ink transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50"><x-icon name="folder" class="h-4 w-4" /></button>
                                    </form>
                                @endcan
                                @can('restore', $issue)
                                    <form method="POST" action="{{ route('journal.editorial.issues.restore', [$journal, $issue]) }}" data-confirm="Pulihkan {{ $issue->label() }} sebagai draf?">
                                        @csrf
                                        <button type="submit" title="Pulihkan dari arsip" aria-label="Pulihkan {{ $issue->label() }}"
                                                class="flex h-8 w-8 items-center justify-center rounded-md border border-line-strong text-ink transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50"><x-icon name="refresh-cw" class="h-4 w-4" /></button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm text-muted">
                <span>Menampilkan {{ $issues->firstItem() }}–{{ $issues->lastItem() }} dari {{ $issues->total() }}</span>
                {{ $issues->links() }}
            </div>
        @endif
    </x-panel>

    @include('editorial.issues.partials.issue-modal')
</x-layouts.app>
