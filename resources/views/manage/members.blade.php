{{-- manage/members.blade.php --}}
<x-layouts.app title="Pengguna & Peran" heading="Pengguna & Peran">
    @if ($pendingCount > 0 && request('status') !== 'pending')
        <x-alert type="warning" title="Ada permintaan peran yang menunggu" class="mb-6">
            Ada <strong>{{ $pendingCount }}</strong> permintaan peran yang menunggu persetujuan Anda.
            <a href="{{ route('journal.manage.members.index', [$journal, 'status' => 'pending']) }}" class="font-semibold underline underline-offset-2 hover:text-ink">Lihat permintaan</a>
        </x-alert>
    @endif

    @php $hasFilter = request()->filled('q') || request()->filled('role') || request()->filled('status'); @endphp

    <x-panel title="Daftar pengguna">
        <x-slot:actions>
            <x-button type="button" variant="gold" size="sm" x-on:click="$dispatch('open-add-member')"><x-icon name="plus" class="h-4 w-4" /> Tambah pengguna</x-button>
        </x-slot:actions>

        <x-table-toolbar>
            <form method="GET" data-auto-submit action="{{ route('journal.manage.members.index', $journal) }}" class="flex flex-wrap items-end gap-3">
                <x-search-field size="compact" class="flex-1 basis-64 border-line-strong!" placeholder="Cari nama, email, atau afiliasi..." />
                <div class="w-full sm:w-48">
                    <x-select size="compact" name="role" aria-label="Peran" standalone class="border-line-strong!" :value="request('role')" placeholder="Semua peran" :options="$filterRoles" />
                </div>
                <div class="w-full sm:w-52">
                    <x-select size="compact" name="status" aria-label="Status" standalone class="border-line-strong!" :value="request('status')" placeholder="Semua status"
                              :options="['pending' => 'Menunggu persetujuan', 'active' => 'Aktif', 'inactive' => 'Nonaktif']" />
                </div>
                @if ($hasFilter)
                    <x-button variant="ghost" size="sm" :href="route('journal.manage.members.index', $journal)">Reset</x-button>
                @endif
            </form>
        </x-table-toolbar>

        @if ($members->isEmpty())
            <div class="p-5">
                @if ($hasFilter)
                    <x-empty-state title="Tidak ada anggota yang sesuai">
                        Tidak ada anggota yang cocok dengan pencarian atau filter Anda. Ubah kata kunci atau reset filter agar hasilnya lebih luas.
                        <x-slot:actions>
                            <x-button variant="outline" size="sm" :href="route('journal.manage.members.index', $journal)">Reset pencarian</x-button>
                        </x-slot:actions>
                    </x-empty-state>
                @else
                    <x-empty-state title="Belum ada anggota">
                        Tambahkan anggota pertama lewat formulir di bawah.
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
                        <th scope="col" class="px-5 py-3">Sejak</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($members as $member)
                    @php
                        $can     = in_array($member->role->slug, $manageable, true);
                        $pending = $member->status === 'pending';
                    @endphp
                    <tr @class(['bg-gold-soft/40' => $pending])>
                        <td class="relative px-5 py-4">
                            @if ($pending)
                                <span class="absolute inset-y-0 left-0 w-0.75 bg-gold" aria-hidden="true"></span>
                            @endif
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-navy text-xs font-bold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($member->user->name, 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-ink">{{ $member->user->name }}</p>
                                    <p class="truncate text-xs text-ink-soft">{{ $member->user->email }}</p>
                                    @if ($member->user->affiliation)
                                        <p class="truncate text-xs text-ink-soft">{{ $member->user->affiliation }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4 text-ink-soft">{{ $member->role->name }}</td>
                        <td class="px-5 py-4">
                            @if ($member->status === 'active') <x-badge tone="ok">Aktif</x-badge>
                            @elseif ($pending) <x-badge tone="warn">Menunggu persetujuan</x-badge>
                            @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 tabular-nums text-ink-soft">{{ \App\Support\Wita::date($member->assigned_at, 'd M Y') }}</td>
                        <td class="px-5 py-4">
                            @if (! $can)
                                <p class="flex items-center justify-end gap-1.5 text-xs text-ink-soft">
                                    <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                    Dikelola Admin Sistem
                                </p>
                            @else
                                <div class="flex flex-wrap items-center justify-end gap-1">
                                    @if ($pending)
                                        <form method="POST" action="{{ route('journal.manage.members.approve', [$journal, $member]) }}">
                                            @csrf
                                            <x-text-action tone="ok">Setujui</x-text-action>
                                        </form>
                                        <form method="POST" action="{{ route('journal.manage.members.reject', [$journal, $member]) }}"
                                              data-confirm="Tolak permintaan peran ini?">
                                            @csrf
                                            <x-text-action tone="bad">Tolak</x-text-action>
                                        </form>
                                    @else
                                        @php $isActive = $member->status === 'active'; @endphp
                                        <form method="POST" action="{{ route('journal.manage.members.toggle', [$journal, $member]) }}"
                                              @if ($isActive) data-confirm="Nonaktifkan peran ini? Pengguna tidak bisa memakai peran ini sampai diaktifkan lagi." data-confirm-tone="gold" @endif>
                                            @csrf
                                            @method('PATCH')
                                            <x-button type="submit" variant="outline" size="icon" :spin="false" :title="$isActive ? 'Nonaktifkan peran' : 'Aktifkan peran'" :aria-label="$isActive ? 'Nonaktifkan peran' : 'Aktifkan peran'">
                                                <x-icon :name="$isActive ? 'ban' : 'check-circle'" class="h-4 w-4 {{ $isActive ? 'text-warn' : 'text-ok' }}" />
                                            </x-button>
                                        </form>
                                        <form method="POST" action="{{ route('journal.manage.members.destroy', [$journal, $member]) }}"
                                              data-confirm="Hapus peran ini?">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="outline" size="icon" :spin="false" title="Hapus peran" aria-label="Hapus peran">
                                                <x-icon name="trash" class="h-4 w-4 text-bad" />
                                            </x-button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <x-slot:footer>
                <div class="flex flex-col items-center justify-between gap-3 sm:flex-row">
                    <p class="text-muted">Menampilkan {{ $members->firstItem() ?? 0 }}–{{ $members->lastItem() ?? 0 }} dari {{ $members->total() }} penugasan</p>
                    <div>{{ $members->links() }}</div>
                </div>
            </x-slot:footer>
        @endif
    </x-panel>

    <div x-data="{ addOpen: {{ $errors->hasAny(['email', 'role']) && old('email') !== null ? 'true' : 'false' }} }"
         x-on:open-add-member.window="addOpen = true" x-on:keydown.escape.window="addOpen = false">
        <x-form-modal model="addOpen" title="Tambah pengguna" :action="route('journal.manage.members.store', $journal)" submit="Tambahkan">
            <p class="text-xs text-muted">Peran Admin Jurnal hanya bisa ditetapkan oleh Admin Sistem.</p>
            <x-input size="compact" name="email" type="email" label="Email pengguna" placeholder="nama@instansi.go.id" icon="mail" hint="Pengguna harus sudah punya akun." />
            <x-select size="compact" name="role" label="Peran" placeholder="Pilih peran" :options="$addRoles" />
        </x-form-modal>
    </div>
</x-layouts.app>
