{{-- admin/journals/index.blade.php --}}

<x-layouts.app title="Direktori Jurnal Global" heading="Direktori Jurnal Global">
    <x-slot:actions>
        <x-button variant="gold" size="sm" :href="route('admin.journals.create')">
            <x-icon name="plus" class="h-4 w-4" /> Tambah Jurnal Baru
        </x-button>
    </x-slot:actions>

    <x-stat-grid :stats="$stats" />

    @php
        $statusLabels = ['active' => 'Aktif', 'pending_config' => 'Pending config', 'archived' => 'Archived'];
        $accreditationStatusLabels = ['expiring' => 'Segera berakhir', 'expired' => 'Berakhir', 'incomplete' => 'Perlu dilengkapi'];
        $staffLabels  = ['no_eic' => 'Tanpa Editor in Chief', 'no_manager' => 'Tanpa Journal Manager'];

        // Filter aktif ditampilkan sebagai chip yang bisa dilepas satu per satu
        $chips = collect();
        if (request()->filled('status')) {
            $chips->push(['label' => 'Status: '.($statusLabels[request('status')] ?? request('status')), 'url' => request()->fullUrlWithoutQuery(['status', 'page'])]);
        }
        if (request()->filled('accreditation')) {
            $chips->push(['label' => 'Akreditasi: SINTA '.request('accreditation'), 'url' => request()->fullUrlWithoutQuery(['accreditation', 'page'])]);
        }
        if (request()->filled('accreditation_status')) {
            $chips->push(['label' => 'Akreditasi: '.($accreditationStatusLabels[request('accreditation_status')] ?? request('accreditation_status')), 'url' => request()->fullUrlWithoutQuery(['accreditation_status', 'page'])]);
        }
        if (request()->filled('staff')) {
            $chips->push(['label' => $staffLabels[request('staff')] ?? request('staff'), 'url' => request()->fullUrlWithoutQuery(['staff', 'page'])]);
        }
        if (request()->boolean('featured')) {
            $chips->push(['label' => 'Jurnal unggulan', 'url' => request()->fullUrlWithoutQuery(['featured', 'page'])]);
        }

        $filterCount = $chips->count();
        $hasQuery    = $filterCount > 0 || request()->filled('q');
    @endphp

    <div class="mt-6 space-y-4">

        {{-- Pencarian dan filter --}}
        <form method="GET" action="{{ route('admin.journals.index') }}" class="space-y-3">
            <div class="flex flex-wrap items-center gap-3">
                <x-search-field size="compact" class="min-w-0 flex-1 border-line-strong!" placeholder="Cari nama jurnal, editor, atau nomor ISSN..." />
                <x-filter-toggle name="featured" label="Hanya jurnal unggulan" :checked="request()->boolean('featured')" />
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="w-full min-w-40 sm:w-auto sm:flex-1">
                    <x-select size="compact" name="status" aria-label="Status" standalone class="border-line-strong!" :value="request('status')" placeholder="Semua status"
                              :options="['active' => 'Aktif', 'pending_config' => 'Pending config', 'archived' => 'Archived']" />
                </div>
                <div class="w-full min-w-40 sm:w-auto sm:flex-1">
                    <x-select size="compact" name="accreditation" aria-label="Akreditasi" standalone class="border-line-strong!" :value="request('accreditation')" placeholder="Semua akreditasi"
                              :options="$accreditations->all()" />
                </div>
                <div class="w-full min-w-40 sm:w-auto sm:flex-1">
                    <x-select size="compact" name="accreditation_status" aria-label="Status akreditasi" standalone class="border-line-strong!" :value="request('accreditation_status')" placeholder="Semua status akreditasi"
                              :options="$accreditationStatusLabels" />
                </div>
                <div class="w-full min-w-40 sm:w-auto sm:flex-1">
                    <x-select size="compact" name="staff" aria-label="Kelengkapan staf" standalone class="border-line-strong!" :value="request('staff')" placeholder="Semua kelengkapan staf"
                              :options="['no_eic' => 'Tanpa Editor in Chief', 'no_manager' => 'Tanpa Journal Manager']" />
                </div>
                @if ($hasQuery)
                    <x-button variant="ghost" size="sm" class="ml-auto" :href="route('admin.journals.index')">Reset</x-button>
                @endif
                <x-button type="submit" variant="gold" size="sm" class="{{ $hasQuery ? '' : 'ml-auto' }}">Terapkan</x-button>
            </div>
        </form>

        <x-filter-chips :chips="$chips" :clear-url="route('admin.journals.index', array_filter(['q' => request('q')]))" />

        @if ($journals->isEmpty())
            @if ($hasQuery)
                <x-empty-state title="Tidak ada jurnal yang sesuai">
                    Tidak ada jurnal yang cocok dengan pencarian atau filter Anda. Ubah kata kunci atau hapus filter agar hasilnya lebih luas.
                    <x-slot:actions>
                        <x-button variant="outline" size="sm" :href="route('admin.journals.index')">Reset pencarian</x-button>
                    </x-slot:actions>
                </x-empty-state>
            @else
                <x-empty-state title="Belum ada jurnal">
                    Tambahkan jurnal pertama untuk mulai mengelola naskah dan penerbitan.
                    <x-slot:actions>
                        <x-button variant="gold" size="sm" :href="route('admin.journals.create')">
                            <x-icon name="plus" class="h-4 w-4" /> Tambah Jurnal Baru
                        </x-button>
                    </x-slot:actions>
                </x-empty-state>
            @endif
        @else
            {{-- Tabel --}}
            <x-panel>
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th scope="col" class="px-5 py-3">Nama jurnal / ISSN</th>
                            <th scope="col" class="px-5 py-3">Editor in Chief</th>
                            <th scope="col" class="px-5 py-3">Journal Manager</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3 text-right">Artikel</th>
                            <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </x-slot:head>

                    @foreach ($journals as $journal)
                        @php
                            $people  = $staff->get($journal->id, collect());
                            $eic     = $people->where('slug', 'eic')->pluck('name')->join(', ');
                            $manager = $people->where('slug', 'journal_admin')->pluck('name')->join(', ');
                            $issn    = $journal->issn ? 'ISSN: '.$journal->issn : ($journal->eissn ? 'e-ISSN: '.$journal->eissn : 'ISSN belum diisi');
                        @endphp
                        <tr>
                            <td class="max-w-sm px-5 py-4">
                                <div>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.journals.edit', $journal) }}" class="font-semibold text-ink transition hover:text-gold-dark focus:outline-none focus-visible:underline">{{ $journal->name }}</a>
                                        <p class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-muted">
                                            <span class="tabular-nums">{{ $issn }}</span>
                                            @if ($journal->accreditation)
                                                <x-badge tone="warn">{{ $journal->accreditation }}</x-badge>
                                            @endif
                                            @php $accreditationStatus = $journal->latestAccreditation?->status(); @endphp
                                            @if (in_array($accreditationStatus, ['expiring', 'expired', 'incomplete'], true))
                                                <x-badge :tone="$accreditationStatus === 'expired' ? 'bad' : 'warn'">Akreditasi: {{ $accreditationStatusLabels[$accreditationStatus] }}</x-badge>
                                            @endif
                                            @if ($journal->is_featured)
                                                <x-badge tone="gold">Unggulan</x-badge>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                @if ($eic)
                                    <span class="block max-w-[14rem] truncate" title="{{ $eic }}">{{ $eic }}</span>
                                @else
                                    <x-badge tone="neutral">Belum ditugaskan</x-badge>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if ($manager)
                                    <span class="block max-w-[14rem] truncate" title="{{ $manager }}">{{ $manager }}</span>
                                @else
                                    <x-badge tone="warn">Belum ditetapkan</x-badge>
                                @endif
                            </td>
                            <td class="px-5 py-4"><x-journal-status-badge :status="$journal->status" /></td>
                            <td class="px-5 py-4 text-right font-semibold tabular-nums">{{ number_format($published->get($journal->id, 0), 0, ',', '.') }}</td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <x-button variant="outline" size="icon" :href="route('admin.journals.edit', $journal)" title="Ubah jurnal" aria-label="Ubah jurnal">
                                        <x-icon name="pen-line" class="h-4 w-4" />
                                    </x-button>
                                    @if ($journal->isActive())
                                        <x-button variant="outline" size="icon" :href="route('journal.home', ['journal' => $journal])" target="_blank" rel="noopener"
                                                  title="Lihat halaman publik" aria-label="Lihat halaman publik">
                                            <x-icon name="external-link" class="h-4 w-4" />
                                        </x-button>
                                    @endif

                                    @php $isArchived = $journal->status === \App\Models\Journal::STATUS_ARCHIVED; @endphp
                                    <div x-data="{ open: false, top: 0, left: 0 }" x-on:scroll.window="open = false" x-on:resize.window="open = false">
                                        <x-button variant="outline" size="icon" title="Tindakan lain" aria-label="Tindakan lain untuk {{ $journal->name }}"
                                                  x-bind:aria-expanded="open"
                                                  x-on:click="const r = $el.getBoundingClientRect(); top = r.bottom + 4; left = r.right; open = ! open">
                                            <x-icon name="more-horizontal" class="h-4 w-4" />
                                        </x-button>

                                        <form method="POST" action="{{ route('admin.journals.status', $journal) }}"
                                              x-show="open" x-cloak x-on:click.outside="open = false" x-on:keydown.escape.window="open = false"
                                              x-bind:style="`top: ${top}px; left: ${left}px`"
                                              class="fixed z-50 w-48 -translate-x-full rounded-xl border border-line-strong bg-white p-1 shadow-pop">
                                            @csrf
                                            @method('PATCH')
                                            @unless ($journal->isActive())
                                                <button type="submit" name="status" value="active"
                                                        class="block w-full rounded-md px-3 py-2 text-left text-sm transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50">Aktifkan jurnal</button>
                                            @endunless
                                            @unless ($isArchived)
                                                <button type="submit" name="status" value="archived"
                                                        data-confirm="Arsipkan jurnal ini? Jurnal tidak akan tampil di situs publik."
                                                        class="block w-full rounded-md px-3 py-2 text-left text-sm text-bad transition hover:bg-bad-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-bad/40">Arsipkan jurnal</button>
                                            @endunless
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                <x-slot:footer>
                    <div class="flex flex-col items-center justify-between gap-3 sm:flex-row">
                        <p class="text-muted">Menampilkan {{ $journals->firstItem() ?? 0 }}–{{ $journals->lastItem() ?? 0 }} dari {{ $journals->total() }} jurnal</p>
                        <div>{{ $journals->links() }}</div>
                    </div>
                </x-slot:footer>
            </x-panel>
        @endif
    </div>
</x-layouts.app>
