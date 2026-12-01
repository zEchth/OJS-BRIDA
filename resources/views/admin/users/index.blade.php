{{-- admin/users/index.blade.php --}}
<x-layouts.app title="Pengguna" heading="Pengguna">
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
            $chips->push(['label' => 'Permintaan pending', 'url' => request()->fullUrlWithoutQuery(['pending', 'page'])]);
        }

        $filterCount = $chips->count();
        $hasQuery    = $filterCount > 0 || request()->filled('q');
    @endphp

    <x-panel title="Daftar pengguna">
        <x-slot:actions>
            <x-button type="button" variant="gold" size="sm" x-on:click="$dispatch('open-add-user')"><x-icon name="plus" class="h-4 w-4" /> Tambah Pengguna</x-button>
        </x-slot:actions>

        <x-table-toolbar>
            <form method="GET" data-auto-submit action="{{ route('admin.users.index') }}" class="space-y-3">
                <x-search-field size="compact" class="border-line-strong!" placeholder="Cari nama, email, atau afiliasi..." />

                <div class="flex flex-wrap items-center gap-3">
                    <div class="w-full min-w-40 sm:w-auto sm:flex-1">
                        <x-select size="compact" name="role" aria-label="Peran" standalone class="border-line-strong!" :value="request('role')" placeholder="Semua peran" :options="$roleOptions" />
                    </div>
                    <div class="w-full min-w-40 sm:w-auto sm:flex-1">
                        <x-select size="compact" name="journal" aria-label="Jurnal" standalone class="border-line-strong!" :value="request('journal')" placeholder="Semua jurnal" :options="$journalOptions" />
                    </div>
                    <div class="w-full min-w-40 sm:w-auto sm:flex-1">
                        <x-select size="compact" name="status" aria-label="Status akun" standalone class="border-line-strong!" :value="request('status')" placeholder="Semua status"
                                  :options="['active' => 'Aktif', 'inactive' => 'Nonaktif']" />
                    </div>
                    <x-filter-toggle name="pending" label="Permintaan pending" :checked="request()->boolean('pending')" />
                </div>
            </form>

            <x-filter-chips :chips="$chips" :clear-url="route('admin.users.index', array_filter(['q' => request('q')]))" class="mt-3" />
        </x-table-toolbar>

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
                            <x-button type="button" variant="gold" size="sm" x-on:click="$dispatch('open-add-user')">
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
                    </tr>
                </x-slot:head>

                @foreach ($users as $user)
                    @php $hasPending = $user->journalRoles->contains('status', 'pending'); @endphp
                    <tr>
                        <td class="relative px-5 py-4">
                            @if ($hasPending)
                                <span class="absolute inset-y-0 left-0 w-0.75 bg-gold" aria-hidden="true" title="Ada permintaan peran yang menunggu"></span>
                            @endif
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-navy text-sm font-bold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.users.show', $user) }}" class="font-semibold text-ink transition hover:text-gold-dark focus:outline-none focus-visible:underline">{{ $user->name }}</a>
                                    <p class="truncate text-xs text-ink-soft">{{ $user->email }}</p>
                                    @if ($user->affiliation)
                                        <p class="truncate text-xs text-ink-soft">{{ $user->affiliation }}</p>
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
                                    <span class="text-xs text-ink-soft">Belum ada peran</span>
                                @endforelse

                                @if ($user->journalRoles->count() > 3)
                                    <span class="text-xs font-semibold text-ink-soft">+{{ $user->journalRoles->count() - 3 }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            @if ($user->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="bad">Nonaktif</x-badge> @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-ink-soft" title="{{ \App\Support\Wita::format($user->last_login_at, 'l, d F Y H:i') }}">{{ $user->last_login_at?->diffForHumans() ?? 'Belum pernah' }}</td>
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

    <div x-data="{ addOpen: {{ $errors->hasAny(['name', 'email', 'affiliation', 'role', 'journal_id']) ? 'true' : 'false' }} }" x-on:open-add-user.window="addOpen = true">
        <x-form-modal model="addOpen" title="Tambah pengguna" :action="route('admin.users.store')" submit="Buat pengguna">
            <p class="text-xs text-muted">Pengguna akan menerima email berisi tautan untuk membuat password sendiri.</p>
            <x-input size="compact" name="name" label="Nama lengkap" required />
            <x-input size="compact" name="email" type="email" label="Email" required />
            <x-input size="compact" name="affiliation" label="Afiliasi / instansi" />
            <x-select size="compact" name="role" label="Peran awal (opsional)" placeholder="Tanpa peran" :options="$roleOptions"
                      hint="Peran tambahan bisa diatur kapan saja di halaman detail pengguna." />
            <x-select size="compact" name="journal_id" label="Jurnal" placeholder="Tidak perlu (Admin Sistem)" :options="$journalOptions"
                      hint="Wajib untuk semua peran kecuali Admin Sistem." />
        </x-form-modal>
    </div>
</x-layouts.app>
