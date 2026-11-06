{{-- index.blade.php --}}

<x-layouts.app title="Direktori Jurnal Global" heading="Direktori Jurnal Global">
    <x-slot:actions>
        <x-button variant="gold" size="sm" :href="route('admin.journals.create')">
            <x-icon name="plus" class="h-4 w-4" /> Tambah Jurnal Baru
        </x-button>
    </x-slot:actions>

    <x-stat-grid :stats="$stats" />

    @php
        $filterCount = collect(['status', 'accreditation', 'staff'])->filter(fn ($k) => request()->filled($k))->count()
            + (request()->boolean('featured') ? 1 : 0);
        $iconBtn = 'inline-flex h-8 w-8 items-center justify-center rounded-md border border-line bg-white text-ink/70 transition hover:bg-sand hover:text-ink';
    @endphp

    <div class="mt-6 space-y-4"
         x-data="{ filters: {{ $filterCount > 0 ? 'true' : 'false' }}, selected: [], ids: @js($journals->pluck('id')->map(fn ($i) => (string) $i)->values()) }">

        {{-- Pencarian dan filter --}}
        <form method="GET" action="{{ route('admin.journals.index') }}" class="rounded-xl border border-line bg-white p-3">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex min-w-0 flex-1 items-center gap-2 px-2">
                    <x-icon name="search" class="h-4 w-4 shrink-0 text-muted" />
                    <input type="text" name="q" value="{{ request('q') }}"
                           placeholder="Cari berdasarkan nama jurnal, editor, atau nomor ISSN..."
                           class="min-w-0 flex-1 border-0 bg-transparent py-2 text-sm text-ink placeholder:text-muted focus:outline-none">
                </div>

                <button type="button" @click="filters = !filters"
                        class="inline-flex items-center gap-2 rounded-md border border-line bg-white px-4 py-2 text-sm font-semibold text-ink transition hover:bg-sand">
                    <x-icon name="sliders" class="h-4 w-4" /> Filter
                    @if ($filterCount > 0)
                        <span class="rounded-full bg-gold px-1.5 text-[11px] font-bold text-white">{{ $filterCount }}</span>
                    @endif
                </button>

                <x-button type="submit" size="sm">Cari</x-button>
            </div>

            <div x-show="filters" x-cloak class="mt-3 grid gap-4 border-t border-line pt-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-select name="status" label="Status" :value="request('status')" placeholder="Semua status"
                          :options="['active' => 'Aktif', 'pending_config' => 'Pending config', 'archived' => 'Archived']" />

                <x-select name="accreditation" label="Akreditasi" :value="request('accreditation')" placeholder="Semua"
                          :options="$accreditations->combine($accreditations)->all()" />

                <x-select name="staff" label="Kelengkapan staf" :value="request('staff')" placeholder="Semua"
                          :options="['no_eic' => 'Tanpa Editor in Chief', 'no_manager' => 'Tanpa Journal Manager']" />

                <div class="flex items-end">
                    <label class="flex items-center gap-2 pb-3 text-sm text-ink">
                        <input type="checkbox" name="featured" value="1" @checked(request()->boolean('featured')) class="h-4 w-4 rounded border-line accent-gold">
                        Hanya jurnal unggulan
                    </label>
                </div>

                <div class="flex gap-3 sm:col-span-2 lg:col-span-4">
                    <x-button type="submit" size="sm">Terapkan</x-button>
                    <x-button variant="ghost" size="sm" :href="route('admin.journals.index')">Reset</x-button>
                </div>
            </div>
        </form>

        {{-- Bilah tindakan massal --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-sand px-4 py-3">
            <label class="flex items-center gap-3 text-sm font-semibold text-ink">
                <input type="checkbox" class="h-4 w-4 rounded border-line accent-gold"
                       :checked="selected.length > 0 && selected.length === ids.length"
                       @change="selected = $event.target.checked ? [...ids] : []">
                Dipilih: <span x-text="selected.length"></span> jurnal
            </label>

            <div class="flex items-center gap-2">
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" :disabled="selected.length === 0"
                            class="inline-flex items-center gap-2 rounded-md border border-line bg-white px-4 py-2 text-sm font-semibold text-ink transition hover:bg-cream disabled:cursor-not-allowed disabled:opacity-50">
                        Tindakan Massal <x-icon name="chevrons-up-down" class="h-4 w-4" />
                    </button>

                    <div x-show="open" x-cloak @click.outside="open = false"
                         class="absolute right-0 z-20 mt-2 w-56 rounded-lg border border-line bg-white p-1 shadow-lg">
                        <button type="submit" form="bulk-form" name="action" value="activate"
                                class="block w-full rounded-md px-3 py-2 text-left text-sm hover:bg-sand">Aktifkan jurnal terpilih</button>
                        <button type="submit" form="bulk-form" name="action" value="archive"
                                @click="if (! confirm('Arsipkan jurnal terpilih? Jurnal tidak akan tampil di situs publik.')) $event.preventDefault()"
                                class="block w-full rounded-md px-3 py-2 text-left text-sm text-bad hover:bg-bad-soft">Arsipkan jurnal terpilih</button>
                    </div>
                </div>

                <a href="{{ route('admin.journals.export', request()->query()) }}"
                   class="inline-flex items-center gap-2 rounded-md border border-line bg-white px-4 py-2 text-sm font-semibold text-ink transition hover:bg-cream">
                    <x-icon name="download" class="h-4 w-4" /> Ekspor CSV
                </a>
            </div>
        </div>

        <form id="bulk-form" method="POST" action="{{ route('admin.journals.bulk') }}">@csrf</form>

        {{-- Tabel --}}
        <x-panel>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-sand text-[11px] font-bold uppercase tracking-wide text-ink/80">
                        <tr>
                            <th class="w-10 px-4 py-3"><span class="sr-only">Pilih</span></th>
                            <th class="px-5 py-3">Nama jurnal / ISSN</th>
                            <th class="px-5 py-3">Editor in Chief</th>
                            <th class="px-5 py-3">Journal Manager</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Artikel</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($journals as $journal)
                            @php
                                $people  = $staff->get($journal->id, collect());
                                $eic     = $people->where('slug', 'eic')->pluck('name')->join(', ');
                                $manager = $people->where('slug', 'journal_admin')->pluck('name')->join(', ');
                                $issn    = $journal->issn ? 'ISSN: '.$journal->issn : ($journal->eissn ? 'e-ISSN: '.$journal->eissn : 'ISSN belum diisi');
                            @endphp
                            <tr class="hover:bg-cream/60">
                                <td class="px-4 py-4">
                                    <input type="checkbox" name="ids[]" value="{{ $journal->id }}" form="bulk-form" x-model="selected"
                                           class="h-4 w-4 rounded border-line accent-gold" aria-label="Pilih {{ $journal->name }}">
                                </td>
                                <td class="max-w-sm px-5 py-4">
                                    <p class="font-semibold text-ink">{{ $journal->name }}</p>
                                    <p class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-muted">
                                        <span>{{ $issn }}</span>
                                        @if ($journal->accreditation)
                                            <x-badge tone="warn">{{ $journal->accreditation }}</x-badge>
                                        @endif
                                        @if ($journal->is_featured)
                                            <x-badge tone="gold">Unggulan</x-badge>
                                        @endif
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($eic) {{ $eic }} @else <x-badge tone="neutral">Belum ditugaskan</x-badge> @endif
                                </td>
                                <td class="px-5 py-4">
                                    @if ($manager) {{ $manager }} @else <x-badge tone="warn">Belum ditetapkan</x-badge> @endif
                                </td>
                                <td class="px-5 py-4"><x-journal-status-badge :status="$journal->status" /></td>
                                <td class="px-5 py-4 text-right font-semibold">{{ number_format($published->get($journal->id, 0), 0, ',', '.') }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.journals.edit', $journal) }}" class="{{ $iconBtn }}" title="Ubah jurnal" aria-label="Ubah jurnal">
                                            <x-icon name="pen-line" class="h-4 w-4" />
                                        </a>
                                        @if ($journal->isActive())
                                            <a href="{{ route('journal.home', ['journal' => $journal]) }}" target="_blank" rel="noopener"
                                               class="{{ $iconBtn }}" title="Lihat halaman publik" aria-label="Lihat halaman publik">
                                                <x-icon name="external-link" class="h-4 w-4" />
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-12 text-center text-muted">Tidak ada jurnal yang sesuai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col items-center justify-between gap-3 border-t border-line px-5 py-4 text-sm text-muted sm:flex-row">
                <p>Menampilkan {{ $journals->firstItem() ?? 0 }}–{{ $journals->lastItem() ?? 0 }} dari {{ $journals->total() }} jurnal</p>
                <div>{{ $journals->links() }}</div>
            </div>
        </x-panel>
    </div>
</x-layouts.app>