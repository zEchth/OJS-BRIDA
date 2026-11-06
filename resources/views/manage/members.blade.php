<x-layouts.app title="Pengguna & Peran" heading="Pengguna & Peran">
    @if ($pendingCount > 0 && request('status') !== 'pending')
        <x-alert type="warning" class="mb-6">
            Ada <strong>{{ $pendingCount }}</strong> permintaan peran yang menunggu persetujuan Anda.
            <a href="{{ route('journal.manage.members.index', [$journal, 'status' => 'pending']) }}" class="font-semibold underline">Lihat permintaan</a>
        </x-alert>
    @endif

    <form method="GET" action="{{ route('journal.manage.members.index', $journal) }}" class="rounded-xl border border-line bg-white p-4">
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="sm:col-span-3">
                <div class="flex items-center gap-2 rounded-md border border-line px-3">
                    <x-icon name="search" class="h-4 w-4 shrink-0 text-muted" />
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari berdasarkan nama, email, atau afiliasi..."
                           class="min-w-0 flex-1 border-0 bg-transparent py-2.5 text-sm text-ink placeholder:text-muted focus:outline-none">
                </div>
            </div>

            <x-select name="role" label="Peran" :value="request('role')" placeholder="Semua peran" :options="$filterRoles" />
            <x-select name="status" label="Status" :value="request('status')" placeholder="Semua status"
                      :options="['pending' => 'Menunggu persetujuan', 'active' => 'Aktif', 'inactive' => 'Nonaktif']" />

            <div class="flex items-end gap-3 pb-0.5">
                <x-button type="submit" size="sm">Terapkan</x-button>
                <x-button variant="ghost" size="sm" :href="route('journal.manage.members.index', $journal)">Reset</x-button>
            </div>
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
                        <th class="px-5 py-3">Sejak</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($members as $member)
                        @php
                            $can = in_array($member->role->slug, $manageable, true);
                            $rowClass = $member->status === 'pending' ? 'bg-gold-soft/40' : 'hover:bg-cream/60';
                        @endphp
                        <tr class="{{ $rowClass }}">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $member->user->name }}</p>
                                <p class="text-xs text-muted">{{ $member->user->email }}</p>
                                @if ($member->user->affiliation)
                                    <p class="text-xs text-muted">{{ $member->user->affiliation }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-ink/80">{{ $member->role->name }}</td>
                            <td class="px-5 py-4">
                                @if ($member->status === 'active') <x-badge tone="ok">Aktif</x-badge>
                                @elseif ($member->status === 'pending') <x-badge tone="warn">Menunggu persetujuan</x-badge>
                                @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-ink/80">{{ $member->assigned_at->translatedFormat('d M Y') }}</td>
                            <td class="px-5 py-4">
                                @if (! $can)
                                    <p class="text-right text-xs text-muted">Dikelola Admin Sistem</p>
                                @else
                                    <div class="flex flex-wrap items-center justify-end gap-3 text-xs font-semibold">
                                        @if ($member->status === 'pending')
                                            <form method="POST" action="{{ route('journal.manage.members.approve', [$journal, $member]) }}">
                                                @csrf
                                                <button type="submit" class="text-ok hover:underline">Setujui</button>
                                            </form>
                                            <form method="POST" action="{{ route('journal.manage.members.reject', [$journal, $member]) }}"
                                                  onsubmit="return confirm('Tolak permintaan peran ini?')">
                                                @csrf
                                                <button type="submit" class="text-bad hover:underline">Tolak</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('journal.manage.members.toggle', [$journal, $member]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-gold hover:text-gold-dark">{{ $member->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('journal.manage.members.destroy', [$journal, $member]) }}"
                                                  onsubmit="return confirm('Hapus peran ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-bad hover:underline">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-muted">Tidak ada anggota yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 border-t border-line px-5 py-4 text-sm text-muted sm:flex-row">
            <p>Menampilkan {{ $members->firstItem() ?? 0 }}–{{ $members->lastItem() ?? 0 }} dari {{ $members->total() }} penugasan</p>
            <div>{{ $members->links() }}</div>
        </div>
    </x-panel>

    <x-panel class="mt-6" title="Tambah anggota" subtitle="Peran Admin Jurnal hanya bisa ditetapkan oleh Admin Sistem.">
        <form method="POST" action="{{ route('journal.manage.members.store', $journal) }}" class="grid gap-4 p-5 sm:grid-cols-3">
            @csrf
            <x-input name="email" type="email" label="Email pengguna" placeholder="nama@instansi.go.id" hint="Pengguna harus sudah punya akun." />
            <x-select name="role" label="Peran" placeholder="Pilih peran" :options="$addRoles" />
            <div class="flex items-start sm:pt-7">
                <x-button type="submit" variant="gold">Tambahkan</x-button>
            </div>
        </form>
    </x-panel>
</x-layouts.app>