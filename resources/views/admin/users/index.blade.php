{{-- admin/users/index.blade.php --}}
<x-layouts.app title="Pengguna" heading="Pengguna">
    <x-slot:actions>
        <x-button variant="gold" size="sm" :href="route('admin.users.create')">
            <x-icon name="plus" class="h-4 w-4" /> Tambah Pengguna
        </x-button>
    </x-slot:actions>

    @php
        $statusLabels = ['active' => 'Aktif', 'inactive' => 'Nonaktif'];

        // Filter aktif ditampilkan sebagai chip yang bisa dilepas satu per satu
        $chips = collect();
        if (request()->filled('role')) {
            $chips->push(['label' => 'Peran: '.collect($roleOptions)->get(request('role'), request('role')), 'url' => request()->fullUrlWithoutQuery(['role', 'page'])]);
        }
        if (request()->filled('journal')) {
            $chips->push(['label' => 'Jurnal: '.collect($journalOptions)->get(request('journal'), request('journal')), 'url' => request()->fullUrlWithoutQuery(['journal', 'page'])]);
        }
        if (request()->filled('status')) {
            $chips->push(['label' => 'Status: '.($statusLabels[request('status')] ?? request('status')), 'url' => request()->fullUrlWithoutQuery(['status', 'page'])]);
        }
        if (request()->boolean('pending')) {
            $chips->push(['label' => 'Ada permintaan peran pending', 'url' => request()->fullUrlWithoutQuery(['pending', 'page'])]);
        }

        $filterCount = $chips->count();
        $hasQuery    = $filterCount > 0 || request()->filled('q');
    @endphp

    <form method="GET" action="{{ route('admin.users.index') }}" class="rounded-xl border border-line-strong bg-white p-3 shadow-card" x-data="{ filters: false }">
        <div class="flex flex-wrap items-center gap-3">
            <x-search-field size="compact" class="flex-1 basis-64" placeholder="Cari berdasarkan nama, email, atau afiliasi..." />

            <x-button variant="outline" size="sm" x-on:click="filters = ! filters" x-bind:class="filters && 'bg-sand'"
                      x-bind:aria-expanded="filters" aria-controls="panel-filter-pengguna">
                <x-icon name="sliders" class="h-4 w-4" /> Filter
                @if ($filterCount > 0)
                    <span class="rounded-full bg-gold px-1.5 text-[11px] font-bold tabular-nums text-white">{{ $filterCount }}</span>
                @endif
            </x-button>

            <x-button type="submit" size="sm">Cari</x-button>
        </div>

        <x-filter-chips :chips="$chips" :clear-url="route('admin.users.index', array_filter(['q' => request('q')]))" class="mt-3 border-t border-line pt-3" />

        <div id="panel-filter-pengguna" x-show="filters" x-cloak
             x-transition:enter="transition duration-200 ease-out"
             x-transition:enter-start="-translate-y-1 opacity-0"
             x-transition:enter-end="translate-y-0 opacity-100"
             class="mt-3 border-t border-line pt-4">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-select size="compact" name="role" label="Peran" :value="request('role')" placeholder="Semua peran" :options="$roleOptions" />
                <x-select size="compact" name="journal" label="Jurnal" :value="request('journal')" placeholder="Semua jurnal" :options="$journalOptions" />
                <x-select size="compact" name="status" label="Status akun" :value="request('status')" placeholder="Semua"
                          :options="['active' => 'Aktif', 'inactive' => 'Nonaktif']" />

                <div class="flex items-end pb-3">
                    <x-checkbox name="pending" value="1" :checked="request()->boolean('pending')" label="Ada permintaan peran pending" />
                </div>
            </div>

            <div class="mt-4 flex gap-3">
                <x-button type="submit" variant="gold" size="sm">Terapkan</x-button>
                <x-button variant="ghost" size="sm" :href="route('admin.users.index')">Reset</x-button>
            </div>
        </div>
    </form>

    <x-panel class="mt-4">
        @if ($users->isEmpty())
            <div class="p-5">
                @if ($hasQuery)
                    <x-empty-state title="Tidak ada pengguna yang sesuai">
                        Tidak ada pengguna yang cocok dengan pencarian atau filter Anda. Ubah kata kunci atau hapus filter agar hasilnya lebih luas.
                        <x-slot:actions>
                            <x-button variant="outline" size="sm" :href="route('admin.users.index')">Reset pencarian</x-button>
                        </x-slot:actions>
                    </x-empty-state>
                @else
                    <x-empty-state title="Belum ada pengguna" icon="users">
                        Tambahkan pengguna pertama untuk mulai memberi mereka peran di jurnal.
                        <x-slot:actions>
                            <x-button variant="gold" size="sm" :href="route('admin.users.create')">
                                <x-icon name="plus" class="h-4 w-4" /> Tambah Pengguna
                            </x-button>
                        </x-slot:actions>
                    </x-empty-state>
                @endif
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">Pengguna</th>
                        <th scope="col" class="px-5 py-3">Peran</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3">Terakhir masuk</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($users as $user)
                    @php $hasPending = $user->journalRoles->contains('status', 'pending'); @endphp
                    <tr>
                        <td class="relative px-5 py-4">
                            @if ($hasPending)
                                <span class="absolute inset-y-0 left-0 w-[3px] bg-gold" aria-hidden="true" title="Ada permintaan peran yang menunggu"></span>
                            @endif
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-navy text-sm font-bold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="font-semibold text-ink transition hover:text-gold-dark focus:outline-none focus-visible:underline">{{ $user->name }}</a>
                                    <p class="truncate text-xs text-ink/70">{{ $user->email }}</p>
                                    @if ($user->affiliation)
                                        <p class="truncate text-xs text-ink/70">{{ $user->affiliation }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @forelse ($user->journalRoles->take(3) as $a)
                                    <x-badge :tone="$a->status === 'pending' ? 'warn' : ($a->status === 'inactive' ? 'bad' : 'neutral')">
                                        {{ $a->role->name }}@if ($a->journal) · {{ $a->journal->abbreviation ?: str($a->journal->name)->limit(18) }}@endif
                                    </x-badge>
                                @empty
                                    <span class="text-xs text-ink/70">Belum ada peran</span>
                                @endforelse

                                @if ($user->journalRoles->count() > 3)
                                    <span class="text-xs font-semibold text-ink/70">+{{ $user->journalRoles->count() - 3 }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            @if ($user->is_active) <x-badge tone="ok" :dot="true">Aktif</x-badge> @else <x-badge tone="bad" :dot="true">Nonaktif</x-badge> @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-ink/80" title="{{ \App\Support\Wita::format($user->last_login_at, 'l, d F Y H:i') }}">{{ $user->last_login_at?->diffForHumans() ?? 'Belum pernah' }}</td>
                        <td class="px-5 py-4">
                            <div class="flex justify-end">
                                <x-button variant="outline" size="icon" :href="route('admin.users.edit', $user)" title="Ubah pengguna" aria-label="Ubah pengguna {{ $user->name }}">
                                    <x-icon name="pen-line" class="h-4 w-4" />
                                </x-button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <x-slot:footer>
                <div class="flex flex-col items-center justify-between gap-3 sm:flex-row">
                    <p class="text-muted">Menampilkan {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} dari {{ $users->total() }} pengguna</p>
                    <div>{{ $users->links() }}</div>
                </div>
            </x-slot:footer>
        @endif
    </x-panel>
</x-layouts.app>
