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
        $staffLabels  = ['no_eic' => 'Tanpa Editor in Chief', 'no_manager' => 'Tanpa Journal Manager'];

        // Filter aktif ditampilkan sebagai chip yang bisa dilepas satu per satu
        $chips = collect();
        if (request()->filled('status')) {
            $chips->push(['label' => 'Status: '.($statusLabels[request('status')] ?? request('status')), 'url' => request()->fullUrlWithoutQuery(['status', 'page'])]);
        }
        if (request()->filled('accreditation')) {
            $chips->push(['label' => 'Akreditasi: '.request('accreditation'), 'url' => request()->fullUrlWithoutQuery(['accreditation', 'page'])]);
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
         x-data="{ filters: false, q: @js((string) request('q')), selected: [], ids: @js($journals->pluck('id')->map(fn ($i) => (string) $i)->values()) }"
         @keydown.slash.window="if (! ['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName)) { $event.preventDefault(); $refs.q.focus() }">

        {{-- Pencarian dan filter --}}
        <form method="GET" action="{{ route('admin.journals.index') }}" class="rounded-xl border border-line-strong bg-white p-3 shadow-card">
            <div class="flex flex-wrap items-center gap-3">
                <label class="group flex min-w-0 flex-1 basis-64 items-center gap-2 rounded-md border border-control bg-white px-3 transition duration-200 focus-within:border-gold focus-within:ring-4 focus-within:ring-gold/20 hover:border-ink/30 focus-within:hover:border-gold">
                    <span class="sr-only">Cari jurnal</span>
                    <x-icon name="search" class="h-4 w-4 shrink-0 text-muted transition-colors group-focus-within:text-gold" />
                    <input type="text" name="q" x-ref="q" x-model="q" autocomplete="off"
                           placeholder="Cari berdasarkan nama jurnal, editor, atau nomor ISSN..."
                           class="min-w-0 flex-1 border-0 bg-transparent py-2 text-sm text-ink placeholder:text-muted focus:outline-none focus:ring-0">
                    <button type="button" x-show="q" x-cloak @click="q = ''; $refs.q.focus()"
                            class="rounded p-1 text-muted transition hover:bg-sand hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50"
                            aria-label="Hapus kata kunci">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                    <kbd x-show="! q" class="hidden rounded border border-line bg-sand px-1.5 py-0.5 text-[11px] font-semibold text-muted md:inline" title="Tekan / untuk mencari">/</kbd>
                </label>

                <x-button variant="outline" size="sm" x-on:click="filters = ! filters" x-bind:class="filters && 'bg-sand'"
                          x-bind:aria-expanded="filters" aria-controls="panel-filter">
                    <x-icon name="sliders" class="h-4 w-4" /> Filter
                    @if ($filterCount > 0)
                        <span class="rounded-full bg-gold px-1.5 text-[11px] font-bold tabular-nums text-white">{{ $filterCount }}</span>
                    @endif
                </x-button>

                <x-button type="submit" size="sm">Cari</x-button>
            </div>

            @if ($chips->isNotEmpty())
                <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-line pt-3">
                    <span class="text-xs font-semibold text-muted">Filter aktif:</span>
                    @foreach ($chips as $chip)
                        <a href="{{ $chip['url'] }}" title="Hapus filter ini" aria-label="Hapus filter {{ $chip['label'] }}"
                           class="inline-flex items-center gap-1.5 rounded-full bg-gold-soft py-1 pl-3 pr-2 text-xs font-semibold text-gold-dark ring-1 ring-inset ring-gold/25 transition hover:bg-gold/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60">
                            {{ $chip['label'] }}
                            <svg class="h-3 w-3" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </a>
                    @endforeach
                    <a href="{{ route('admin.journals.index', array_filter(['q' => request('q')])) }}"
                       class="ml-1 text-xs font-semibold text-muted underline-offset-4 transition hover:text-ink hover:underline">Hapus semua</a>
                </div>
            @endif

            <div id="panel-filter" x-show="filters" x-cloak
                 x-transition:enter="transition duration-200 ease-out"
                 x-transition:enter-start="-translate-y-1 opacity-0"
                 x-transition:enter-end="translate-y-0 opacity-100"
                 class="mt-3 grid gap-4 border-t border-line pt-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-select size="compact" name="status" label="Status" :value="request('status')" placeholder="Semua status"
                          :options="['active' => 'Aktif', 'pending_config' => 'Pending config', 'archived' => 'Archived']" />

                <x-select size="compact" name="accreditation" label="Akreditasi" :value="request('accreditation')" placeholder="Semua"
                          :options="$accreditations->combine($accreditations)->all()" />

                <x-select size="compact" name="staff" label="Kelengkapan staf" :value="request('staff')" placeholder="Semua"
                          :options="['no_eic' => 'Tanpa Editor in Chief', 'no_manager' => 'Tanpa Journal Manager']" />

                <div class="flex items-end pb-3">
                    <x-checkbox name="featured" value="1" :checked="request()->boolean('featured')" label="Hanya jurnal unggulan" />
                </div>

                <div class="flex gap-3 sm:col-span-2 lg:col-span-4">
                    <x-button type="submit" variant="gold" size="sm">Terapkan</x-button>
                    <x-button variant="ghost" size="sm" :href="route('admin.journals.index')">Reset</x-button>
                </div>
            </div>
        </form>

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
