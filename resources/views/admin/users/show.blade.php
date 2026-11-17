{{-- admin/users/show.blade.php -- Detail pengguna (hanya baca) dan pengelolaan peran. Data akun diubah lewat tombol Edit (modal). --}}
@php $isActive = session()->hasOldInput() ? (bool) old('is_active') : (bool) $user->is_active; @endphp
<x-layouts.app :title="$user->name" heading="Detail Pengguna">
    <x-slot:actions>
        <div class="flex items-center gap-2">
            <x-button variant="outline" size="sm" :href="route('admin.users.index')">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                Semua pengguna
            </x-button>
        </div>
    </x-slot:actions>

    <div class="grid items-start gap-6 xl:grid-cols-5">
        {{-- Data pengguna --}}
        <div class="space-y-6 xl:col-span-2"
             x-data="{ editOpen: {{ $errors->hasAny(['name', 'email', 'affiliation', 'is_active']) ? 'true' : 'false' }} }"
             x-on:keydown.escape.window="editOpen = false">
            <x-panel title="Data pengguna">
                <x-slot:actions>
                    <x-button type="button" variant="gold" size="sm" x-on:click="editOpen = true">
                        <x-icon name="pen-line" class="h-4 w-4" /> Edit
                    </x-button>
                </x-slot:actions>

                <div class="flex items-center gap-4 border-b border-line-soft bg-linear-to-r from-gold-soft/70 to-transparent px-5 py-5">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-gold text-xl font-bold text-ink ring-4 ring-gold/15" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <p class="truncate text-base font-bold tracking-tight text-ink">{{ $user->name }}</p>
                        <p class="mt-0.5 text-xs text-ink/70">
                            Terakhir masuk: {{ \App\Support\Wita::format($user->last_login_at, 'd M Y H:i') ?? 'belum pernah' }}
                        </p>
                    </div>
                </div>

                <dl class="space-y-5 p-5">
                    <x-detail-item label="Nama lengkap" :value="$user->name" />
                    <x-detail-item label="Email" :value="$user->email" />
                    <x-detail-item label="Afiliasi / instansi" :value="$user->affiliation" />
                    <x-detail-item label="Status akun">
                        @if ($user->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="bad">Nonaktif</x-badge> @endif
                    </x-detail-item>
                </dl>
            </x-panel>

            <x-form-modal model="editOpen" title="Ubah data pengguna" method="PUT" :action="route('admin.users.update', $user)" submit="Simpan perubahan">
                <x-input name="name" label="Nama lengkap" :value="$user->name" required />
                <x-input name="email" type="email" label="Email" :value="$user->email" required />
                <x-input name="affiliation" label="Afiliasi / instansi" :value="$user->affiliation" />
                <div>
                    <x-toggle name="is_active" value="1" :checked="$isActive"
                              label="Akun aktif"
                              description="Akun nonaktif tidak bisa masuk. Data dan riwayatnya tetap tersimpan." />
                    @error('is_active')
                        <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p>
                    @enderror
                </div>
            </x-form-modal>

            <x-panel title="Keamanan">
                <form method="POST" action="{{ route('admin.users.reset-link', $user) }}" class="flex flex-wrap items-center justify-between gap-4 p-5">
                    @csrf
                    <p class="min-w-48 flex-1 text-sm text-ink/80">Kirim email berisi tautan agar pengguna mengatur ulang passwordnya.</p>
                    <x-button type="submit" variant="outline" size="sm" class="shrink-0">
                        <x-icon name="mail" class="h-4 w-4" /> Kirim tautan
                    </x-button>
                </form>
            </x-panel>
        </div>

        {{-- Peran --}}
        <div class="xl:col-span-3" x-data="{ addRoleOpen: {{ $errors->hasAny(['role', 'journal_id']) ? 'true' : 'false' }} }">
        <x-panel title="Peran" subtitle="Peran yang aktif dapat dipilih pengguna lewat kartu pengguna di sidebar.">
            <x-slot:actions>
                <x-button type="button" variant="gold" size="sm" x-on:click="addRoleOpen = true">
                    <x-icon name="plus" class="h-4 w-4" /> Tambah peran
                </x-button>
            </x-slot:actions>

            @if (count($assignments) === 0)
                <div class="p-5">
                    <x-empty-state title="Belum ada peran" icon="users">
                        Pengguna ini belum memiliki peran. Tambahkan lewat tombol Tambah peran.
                    </x-empty-state>
                </div>
            @else
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th scope="col" class="px-5 py-3">Peran</th>
                            <th scope="col" class="px-5 py-3">Jurnal</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </x-slot:head>

                    @foreach ($assignments as $assignment)
                        <tr>
                            <td class="px-5 py-4 font-semibold text-ink">{{ $assignment->role->name }}</td>
                            <td class="px-5 py-4 text-ink/80">{{ $assignment->journal?->name ?? 'Seluruh sistem' }}</td>
                            <td class="px-5 py-4">
                                @if ($assignment->status === 'active') <x-badge tone="ok">Aktif</x-badge>
                                @elseif ($assignment->status === 'pending') <x-badge tone="warn">Menunggu persetujuan</x-badge>
                                @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">@include('admin.partials.assignment-actions', ['assignment' => $assignment])</td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-panel>

        <x-form-modal model="addRoleOpen" title="Tambah peran" :action="route('admin.users.assignments.store', $user)" submit="Tambah peran">
            <x-select name="role" label="Peran" placeholder="Pilih peran" :options="$roleOptions" />
            <x-select name="journal_id" label="Jurnal" placeholder="Tidak perlu (Admin Sistem)" :options="$journalOptions" />
        </x-form-modal>
        </div>
    </div>
</x-layouts.app>
