{{-- author/submissions-index.blade.php -- Naskah: daftar naskah milik author. --}}
@php
    $url   = fn (array $except = []) => route('submissions.index', array_diff_key(array_filter(['q' => $search, 'jurnal' => $journal?->slug, 'status' => $status]), array_flip($except)));
    $chips = array_values(array_filter([
        $search !== '' ? ['label' => 'Cari: '.$search, 'url' => $url(['q'])] : null,
        $journal       ? ['label' => 'Jurnal: '.$journal->name, 'url' => $url(['jurnal'])] : null,
        $status        ? ['label' => 'Status: '.$statusOptions[$status], 'url' => $url(['status'])] : null,
    ]));
@endphp
<x-layouts.app title="Naskah" heading="Naskah">
    <x-stat-grid :stats="$stats" />

    <x-panel title="Daftar naskah" class="mt-6">
        <x-slot:actions>
            <x-button variant="gold" size="sm" :href="route('wizard.create')"><x-icon name="plus" class="h-4 w-4" /> Kirim Naskah</x-button>
        </x-slot:actions>

        <x-table-toolbar>
            <form method="GET" data-auto-submit action="{{ route('submissions.index') }}" class="flex flex-wrap items-end gap-3">
                <x-search-field size="compact" class="flex-1 basis-64 border-line-strong!" placeholder="Cari judul atau ID (mis. BR-12)..." />
                <div class="w-full sm:w-72">
                    <x-select name="jurnal" size="compact" aria-label="Jurnal" :options="$journals" :value="$journal?->slug" placeholder="Semua jurnal" />
                </div>
                <div class="w-full sm:w-52">
                    <x-select name="status" size="compact" aria-label="Status" :options="$statusOptions" :value="$status" placeholder="Semua status" />
                </div>
            </form>

            <x-filter-chips :chips="$chips" :clear-url="route('submissions.index')" class="mt-3" />
        </x-table-toolbar>

        @if ($submissions->isEmpty())
            <div class="p-5">
                @if (count($chips) > 0)
                    <x-empty-state title="Tidak ada naskah yang cocok" icon="search-x">
                        Coba ubah atau hapus pencarian dan filter.
                    </x-empty-state>
                @else
                    <x-empty-state title="Belum ada naskah" icon="file-text">
                        Naskah yang Anda kirim akan tampil di sini beserta statusnya.
                        <x-slot:actions>
                            <x-button variant="gold" :href="route('wizard.create')">Kirim Naskah</x-button>
                        </x-slot:actions>
                    </x-empty-state>
                @endif
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">ID</th>
                        <th scope="col" class="px-5 py-3">Judul</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Jurnal</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Status</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Diperbarui</th>
                    </tr>
                </x-slot:head>

                @foreach ($submissions as $submission)
                    <tr>
                        <td class="whitespace-nowrap px-5 py-4"><x-submission-id :id="$submission->id" /></td>
                        <td class="max-w-sm px-5 py-4">
                            <a href="{{ route('submissions.show', $submission) }}" class="line-clamp-2 font-medium text-ink hover:underline" title="{{ $submission->display_title }}">{{ $submission->display_title }}</a>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 md:hidden"><x-status-badge :status="$submission->status->value" /><span class="text-xs text-muted">{{ $submission->journal->name }}</span></div></td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink-soft">{{ $submission->journal->name }}</td>
                        <td class="hidden md:table-cell px-5 py-4"><x-status-badge :status="$submission->status->value" /></td>
                        <td class="hidden md:table-cell whitespace-nowrap px-5 py-4">
                            <p class="tabular-nums text-ink-soft">{{ \App\Support\Wita::date($submission->updated_at, 'd M Y') }}</p>
                            <p class="text-xs text-muted">{{ $submission->updated_at->diffForHumans() }}</p>
                        </td>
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
