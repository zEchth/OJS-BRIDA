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

    <div class="mt-6 space-y-4"
         x-data="{ selected: [], ids: @js($journals->pluck('id')->map(fn ($i) => (string) $i)->values()) }">

        {{-- Pencarian dan filter --}}
        <form method="GET" action="{{ route('admin.journals.index') }}" class="space-y-3">
            <x-search-field size="compact" class="border-line-strong!" placeholder="Cari nama jurnal, editor, atau nomor ISSN..." />

            <div class="flex flex-wrap items-end gap-3">
                <div class="w-full sm:w-44">
                    <x-select size="compact" name="status" aria-label="Status" standalone class="border-line-strong!" :value="request('status')" placeholder="Semua status"
                              :options="['active' => 'Aktif', 'pending_config' => 'Pending config', 'archived' => 'Archived']" />
                </div>
                <div class="w-full sm:w-48">
                    <x-select size="compact" name="accreditation" aria-label="Akreditasi" standalone class="border-line-strong!" :value="request('accreditation')" placeholder="Semua akreditasi"
                              :options="$accreditations->all()" />
                </div>
                <div class="w-full sm:w-52">
                    <x-select size="compact" name="accreditation_status" aria-label="Status akreditasi" standalone class="border-line-strong!" :value="request('accreditation_status')" placeholder="Semua status akreditasi"
                              :options="$accreditationStatusLabels" />
                </div>
                <div class="w-full sm:w-56">
                    <x-select size="compact" name="staff" aria-label="Kelengkapan staf" standalone class="border-line-strong!" :value="request('staff')" placeholder="Semua kelengkapan staf"
                              :options="['no_eic' => 'Tanpa Editor in Chief', 'no_manager' => 'Tanpa Journal Manager']" />
                </div>
                <x-filter-toggle name="featured" label="Hanya jurnal unggulan" :checked="request()->boolean('featured')" />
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
            {{-- Bilah tindakan massal: berubah warna saat ada yang dipilih --}}
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border px-4 py-3 transition-colors duration-300"
                 :class="selected.length ? 'border-gold/40 bg-gold-soft' : 'border-line bg-sand'">
                <x-checkbox class="font-semibold"
                            aria-label="Pilih semua jurnal di halaman ini"
                            x-bind:checked="selected.length > 0 && selected.length === ids.length"
                            x-effect="$el.indeterminate = selected.length > 0 && selected.length < ids.length"
                            x-on:change="selected = $event.target.checked ? [...ids] : []">
                    Dipilih: <span class="tabular-nums" x-text="selected.length"></span> jurnal
                </x-checkbox>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative" x-data="{ open: false }">
                        <x-button variant="outline" size="sm" x-on:click="open = ! open" x-bind:disabled="selected.length === 0"
                                  x-bind:aria-expanded="open" title="Pilih jurnal terlebih dahulu">
                            Tindakan Massal <x-icon name="chevrons-up-down" class="h-4 w-4" />
                        </x-button>

                        <div x-show="open" x-cloak @click.outside="open = false" @keydown.escape.window="open = false"
                             x-transition:enter="transition duration-150 ease-out"
                             x-transition:enter-start="-translate-y-1 scale-95 opacity-0"
                             x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                             class="absolute right-0 z-20 mt-2 w-60 origin-top-right rounded-xl border border-line-strong bg-white p-1 shadow-pop">
                            <button type="submit" form="bulk-form" name="action" value="activate"
                                    class="block w-full rounded-md px-3 py-2 text-left text-sm transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50">Aktifkan jurnal terpilih</button>
                            <button type="submit" form="bulk-form" name="action" value="archive"
                                    data-confirm="Arsipkan jurnal terpilih? Jurnal tidak akan tampil di situs publik."
                                    class="block w-full rounded-md px-3 py-2 text-left text-sm text-bad transition hover:bg-bad-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-bad/40">Arsipkan jurnal terpilih</button>
                        </div>
                    </div>

                    <x-button variant="outline" size="sm" :href="route('admin.journals.export', request()->query())">
                        <x-icon name="download" class="h-4 w-4" /> Ekspor CSV
                    </x-button>
                </div>
            </div>

            <form id="bulk-form" method="POST" action="{{ route('admin.journals.bulk') }}">@csrf</form>

            {{-- Tabel --}}
            <x-panel>
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th scope="col" class="w-12 py-3 pl-5 pr-0"><span class="sr-only">Pilih</span></th>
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
                        <tr :class="selected.includes('{{ $journal->id }}') && 'bg-gold-soft/50'">
                            <td class="py-4 pl-5 pr-0">
                                <x-checkbox name="ids[]" value="{{ $journal->id }}" form="bulk-form" x-model="selected"
                                            aria-label="Pilih {{ $journal->name }}" />
                            </td>
                            <td class="max-w-sm px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <x-journal-avatar :journal="$journal" />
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
