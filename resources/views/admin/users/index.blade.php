<x-layouts.app title="Pengguna" heading="Pengguna">
    <x-slot:actions>
        <x-button variant="gold" size="sm" :href="route('admin.users.create')">
            <x-icon name="plus" class="h-4 w-4" /> Tambah Pengguna
        </x-button>
    </x-slot:actions>

    @php
        $iconBtn = 'inline-flex h-8 w-8 items-center justify-center rounded-md border border-line bg-white text-ink/70 transition hover:bg-sand hover:text-ink';
    @endphp

    <form method="GET" action="{{ route('admin.users.index') }}" class="rounded-xl border border-line bg-white p-4">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2 lg:col-span-4">
                <div class="flex items-center gap-2 rounded-md border border-line px-3">
                    <x-icon name="search" class="h-4 w-4 shrink-0 text-muted" />
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari berdasarkan nama, email, atau afiliasi..."
                           class="min-w-0 flex-1 border-0 bg-transparent py-2.5 text-sm text-ink placeholder:text-muted focus:outline-none">
                </div>
            </div>

            <x-select name="role" label="Peran" :value="request('role')" placeholder="Semua peran" :options="$roleOptions" />
            <x-select name="journal" label="Jurnal" :value="request('journal')" placeholder="Semua jurnal" :options="$journalOptions" />
            <x-select name="status" label="Status akun" :value="request('status')" placeholder="Semua"
                      :options="['active' => 'Aktif', 'inactive' => 'Nonaktif']" />

            <div class="flex items-end">
                <label class="flex items-center gap-2 pb-3 text-sm text-ink">
                    <input type="checkbox" name="pending" value="1" @checked(request()->boolean('pending')) class="h-4 w-4 rounded border-line accent-gold">
                    Ada permintaan peran pending
                </label>
            </div>
        </div>

        <div class="mt-4 flex gap-3">
            <x-button type="submit" size="sm">Terapkan</x-button>
            <x-button variant="ghost" size="sm" :href="route('admin.users.index')">Reset</x-button>
        </div>
    </form>

    <x-panel class="mt-4">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[11px] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th class="px-5 py-3">Pengguna</th>
                        <th class="px-5 py-3">Peran</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Terakhir masuk</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($users as $user)
                        <tr class="hover:bg-cream/60">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $user->name }}</p>
                                <p class="text-xs text-muted">{{ $user->email }}</p>
                                @if ($user->affiliation)
                                    <p class="text-xs text-muted">{{ $user->affiliation }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @forelse ($user->journalRoles->take(3) as $a)
                                        <x-badge :tone="$a->status === 'pending' ? 'warn' : ($a->status === 'inactive' ? 'bad' : 'neutral')">
                                            {{ $a->role->name }}@if ($a->journal) · {{ $a->journal->abbreviation ?: str($a->journal->name)->limit(18) }}@endif
                                        </x-badge>
                                    @empty
                                        <span class="text-xs text-muted">Belum ada peran</span>
                                    @endforelse

                                    @if ($user->journalRoles->count() > 3)
                                        <span class="text-xs text-muted">+{{ $user->journalRoles->count() - 3 }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                @if ($user->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="bad">Nonaktif</x-badge> @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-ink/80">{{ $user->last_login_at?->diffForHumans() ?? 'Belum pernah' }}</td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="{{ $iconBtn }}" title="Ubah pengguna" aria-label="Ubah pengguna">
                                        <x-icon name="pen-line" class="h-4 w-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-muted">Tidak ada pengguna yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 border-t border-line px-5 py-4 text-sm text-muted sm:flex-row">
            <p>Menampilkan {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} dari {{ $users->total() }} pengguna</p>
            <div>{{ $users->links() }}</div>
        </div>
    </x-panel>
</x-layouts.app>