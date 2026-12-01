{{-- admin/journals/index.blade.php --}}

<x-layouts.app title="Direktori Jurnal Global" heading="Direktori Jurnal Global">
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

        <div x-data="{ staffPanel: {{ session('staff_panel', old('staff_panel')) ? (int) session('staff_panel', old('staff_panel')) : 'null' }}, addStaff: {{ $errors->hasAny(['email', 'role']) ? 'true' : 'false' }}, names: @js($journals->pluck('name', 'id')), storeUrls: @js($journals->mapWithKeys(fn ($journal) => [$journal->id => route('admin.journals.staff.store', $journal)])) }"
             x-on:keydown.escape.window="staffPanel = null">
            <x-panel title="Daftar jurnal">
                <x-slot:actions>
                    <x-button variant="gold" size="sm" :href="route('admin.journals.create')"><x-icon name="plus" class="h-4 w-4" /> Tambah Jurnal Baru</x-button>
                </x-slot:actions>

                <x-table-toolbar>
                    {{-- Pencarian dan filter --}}
                    <form method="GET" data-auto-submit action="{{ route('admin.journals.index') }}" class="space-y-3">
                        <div class="flex flex-wrap items-center gap-3">
                            <x-search-field size="compact" class="min-w-0 flex-1 border-line-strong!" placeholder="Cari nama jurnal, editor, atau nomor ISSN..." />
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
                            <x-filter-toggle name="featured" label="Hanya jurnal unggulan" :checked="request()->boolean('featured')" />
                        </div>
                    </form>

                    <x-filter-chips :chips="$chips" :clear-url="route('admin.journals.index', array_filter(['q' => request('q')]))" class="mt-3" />
                </x-table-toolbar>

                @if ($journals->isEmpty())
                    <div class="p-5">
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
                    </div>
                @else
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
                                $people  = $staff->get($journal->id, collect())->where('status', 'active');
                                $eic     = $people->filter(fn ($a) => $a->role->slug === 'eic')->map(fn ($a) => $a->user->name)->join(', ');
                                $manager = $people->filter(fn ($a) => $a->role->slug === 'journal_admin')->map(fn ($a) => $a->user->name)->join(', ');
                                $issn    =$journal->issn ? 'ISSN: '.$journal->issn : ($journal->eissn ? 'e-ISSN: '.$journal->eissn : 'ISSN belum diisi');
                            @endphp
                            <tr>
                                <td class="max-w-sm px-5 py-4">
                                    <div>
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.journals.show', $journal) }}" class="font-semibold text-ink transition hover:text-gold-dark focus:outline-none focus-visible:underline">{{ $journal->name }}</a>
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
                                        <span class="block max-w-56 truncate" title="{{ $eic }}">{{ $eic }}</span>
                                    @else
                                        <x-badge tone="neutral">Belum ditugaskan</x-badge>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    @if ($manager)
                                        <span class="block max-w-56 truncate" title="{{ $manager }}">{{ $manager }}</span>
                                    @else
                                        <x-badge tone="warn">Belum ditetapkan</x-badge>
                                    @endif
                                </td>
                                <td class="px-5 py-4"><x-journal-status-badge :status="$journal->status" /></td>
                                <td class="px-5 py-4 text-right font-semibold tabular-nums">{{ number_format($published->get($journal->id, 0), 0, ',', '.') }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-2">
                                        <x-button type="button" variant="outline" size="icon" title="Staf jurnal" aria-label="Staf jurnal {{ $journal->name }}"
                                                  x-on:click="staffPanel = {{ $journal->id }}; addStaff = false">
                                            <x-icon name="users" class="h-4 w-4" />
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
                @endif
            </x-panel>

            {{-- Panel staf: meluncur dari kanan ke kiri --}}
            <div x-show="staffPanel !== null" x-cloak class="fixed inset-0 z-[70]" role="dialog" aria-modal="true" aria-label="Staf jurnal">
                <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="staffPanel !== null" x-transition.opacity.duration.200ms x-on:click="staffPanel = null" aria-hidden="true"></div>

                <aside x-show="staffPanel !== null" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                       x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
                       class="absolute inset-y-0 right-0 flex w-full max-w-2xl flex-col overflow-hidden rounded-l-2xl border-l border-line-strong bg-white shadow-pop">
                    <header class="flex items-start justify-between gap-3 border-b border-line px-5 py-4">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-muted">Staf jurnal</p>
                            <h2 class="mt-0.5 text-base font-bold tracking-tight text-ink" x-text="names[staffPanel]"></h2>
                        </div>
                        <button type="button" class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50" x-on:click="staffPanel = null" aria-label="Tutup">
                            <x-icon name="x" class="h-5 w-5" />
                        </button>
                    </header>

                    <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        @if ($errors->has('general'))
                            <x-alert type="error" title="Aksi tidak dapat dilakukan">{{ $errors->first('general') }}</x-alert>
                        @endif

                        <div class="flex items-center justify-between gap-3">
                            <x-button type="button" variant="gold" size="sm" x-show="! addStaff" x-on:click="addStaff = true">
                                <x-icon name="plus" class="h-4 w-4" /> Tambah staf
                            </x-button>
                        </div>

                        <form method="POST" x-show="addStaff" x-cloak x-bind:action="storeUrls[staffPanel]"
                              class="space-y-4 rounded-lg border border-line-strong bg-sand/60 p-4">
                            @csrf
                            <input type="hidden" name="staff_panel" x-bind:value="staffPanel">
                            {{-- Daftar pengguna muncul saat kolom difokuskan dan tersaring sambil mengetik; memilih nama mengisi email --}}
                            <div x-data="userSuggest({ url: @js(route('admin.users.suggest')) })"
                                 x-on:focusin="if ($event.target.name === 'email') show($event.target.value)"
                                 x-on:input="if ($event.target.name === 'email') show($event.target.value)"
                                 x-on:click.outside="open = false" x-on:keydown.escape.stop="open = false">
                                <x-input size="compact" name="email" type="email" label="Email pengguna" placeholder="Ketik nama atau email" autocomplete="off" hint="Pilih dari daftar atau ketik email. Pengguna harus sudah punya akun terverifikasi." />
                                <div x-show="open && results !== null" x-cloak class="mt-1.5 max-h-64 overflow-y-auto rounded-lg border border-line-strong bg-white transition-opacity" :class="loading && 'opacity-60'">
                                    <p x-show="failed" class="px-3 py-2 text-sm text-bad">Daftar pengguna gagal dimuat. Ketik email lengkap.</p>
                                    <p x-show="! failed && results?.length === 0" class="px-3 py-2 text-sm text-muted">Tidak ada pengguna yang cocok.</p>
                                    <ul x-show="! failed && results?.length > 0" class="divide-y divide-line">
                                        <template x-for="user in results ?? []" :key="user.email">
                                            <li>
                                                <button type="button" x-on:click="pick(user)" class="block w-full px-3 py-2 text-left text-sm transition hover:bg-sand focus:bg-sand focus:outline-none">
                                                    <span class="block truncate font-semibold text-ink" x-text="user.name"></span>
                                                    <span class="block truncate text-xs text-muted" x-text="user.email"></span>
                                                </button>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </div>
                            <x-select size="compact" name="role" label="Peran" placeholder="Pilih peran" :options="$roleOptions" />
                            <div class="flex justify-end gap-2">
                                <x-button type="button" variant="outline" size="sm" x-on:click="addStaff = false">Batal</x-button>
                                <x-button type="submit" variant="gold" size="sm">Tambah staf</x-button>
                            </div>
                        </form>

                        @foreach ($journals as $journal)
                            @php
                                $assignments = $staff->get($journal->id, collect());
                                $counts      = $memberCounts->get($journal->id, collect());
                                $active      = $assignments->where('status', 'active')->map(fn ($a) => $a->role->slug);
                            @endphp
                            <div x-show="staffPanel === {{ $journal->id }}" x-cloak class="space-y-4">
                                <p class="text-xs text-muted">Reviewer aktif: {{ $counts['reviewer'] ?? 0 }} &middot; Author aktif: {{ $counts['author'] ?? 0 }}</p>

                                @unless ($active->contains('eic') && $active->contains('journal_admin'))
                                    <div class="flex flex-wrap gap-2">
                                        @unless ($active->contains('eic')) <x-badge tone="neutral">Belum ada Editor in Chief</x-badge> @endunless
                                        @unless ($active->contains('journal_admin')) <x-badge tone="warn">Belum ada Journal Manager</x-badge> @endunless
                                    </div>
                                @endunless

                                @if ($assignments->isEmpty())
                                    <p class="rounded-lg border border-dashed border-line-strong px-4 py-8 text-center text-sm text-muted">Belum ada staf. Tambahkan Admin Jurnal dan Editor in Chief lewat tombol Tambah staf.</p>
                                @else
                                    <ul class="divide-y divide-line rounded-lg border border-line-strong">
                                        @foreach ($assignments as $assignment)
                                            {{-- Satu baris per staf: nama (peran · email di bawahnya), status, lalu tombol aksi --}}
                                            <li class="flex items-center gap-3 px-4 py-3 text-sm">
                                                <div class="min-w-0 flex-1">
                                                    <a href="{{ route('admin.users.show', $assignment->user) }}" class="block truncate font-semibold text-ink hover:text-gold-dark">{{ $assignment->user->name }}</a>
                                                    <span class="block truncate text-xs text-muted"><span class="font-semibold text-ink-soft">{{ $assignment->role->name }}</span> · {{ $assignment->user->email }}</span>
                                                </div>
                                                <span class="shrink-0">
                                                    @if ($assignment->status === 'active') <x-badge tone="ok">Aktif</x-badge>
                                                    @elseif ($assignment->status === 'pending') <x-badge tone="warn">Menunggu</x-badge>
                                                    @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                                                </span>
                                                <div class="shrink-0">
                                                    @include('admin.partials.assignment-actions', ['assignment' => $assignment, 'reopenPanel' => $journal->id])
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </aside>
            </div>
            </div>
    </div>
</x-layouts.app>
