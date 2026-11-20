{{-- admin/users/show.blade.php -- Detail pengguna: kartu ringkasan (Edit lewat modal, kirim tautan reset password dengan konfirmasi) di atas tabel Peran. --}}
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

    {{-- Susunan atas-bawah: ringkasan pengguna selebar halaman, lalu tabel Peran selebar halaman --}}
    <div class="space-y-stack">
        {{-- Ringkasan pengguna --}}
        <div x-data="{ editOpen: {{ $errors->hasAny(['name', 'email', 'affiliation', 'is_active']) ? 'true' : 'false' }} }"
             x-on:keydown.escape.window="editOpen = false">
            <section class="overflow-hidden rounded-xl border border-line-strong bg-white shadow-card" aria-label="Data pengguna">
                <div class="flex flex-wrap items-center gap-x-5 gap-y-4 bg-linear-to-r from-gold-soft/70 to-transparent p-panel">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-gold text-xl font-bold text-ink ring-4 ring-gold/15" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <h2 class="truncate text-lg font-bold tracking-tight text-ink">{{ $user->name }}</h2>
                            @if ($user->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="bad">Nonaktif</x-badge> @endif
                        </div>
                        <p class="mt-1 flex flex-wrap gap-x-2 text-sm text-ink-soft">
                            <a href="mailto:{{ $user->email }}" class="text-info hover:underline">{{ $user->email }}</a>
                            <span aria-hidden="true">·</span>
                            <span>{{ $user->affiliation ?: 'Afiliasi belum diisi' }}</span>
                        </p>
                        <p class="mt-1 text-xs text-muted">
                            Terakhir masuk: {{ \App\Support\Wita::format($user->last_login_at, 'd M Y H:i') ?? 'belum pernah' }}
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <form method="POST" action="{{ route('admin.users.reset-link', $user) }}"
                              data-confirm="Kirim email ke {{ $user->email }} berisi tautan untuk mengatur ulang password?"
                              data-confirm-title="Kirim tautan reset password" data-confirm-ok="Ya, kirim" data-confirm-tone="gold">
                            @csrf
                            <x-button type="submit" variant="outline" size="sm">
                                <x-icon name="mail" class="h-4 w-4" /> Kirim tautan reset password
                            </x-button>
                        </form>
                        <x-button type="button" variant="gold" size="sm" x-on:click="editOpen = true">
                            <x-icon name="pen-line" class="h-4 w-4" /> Edit
                        </x-button>
                    </div>
                </div>
            </section>

            <x-form-modal model="editOpen" title="Ubah data pengguna" method="PUT" :action="route('admin.users.update', $user)" submit="Simpan perubahan">
                <x-input name="name" label="Nama lengkap" :value="$user->name" required />
                <x-input name="email" type="email" label="Email" :value="$user->email" required />
                <x-input name="affiliation" label="Afiliasi / instansi" :value="$user->affiliation" />
                <div>
                    @if ($accountLock)
                        {{-- Sakelar terkunci tidak ikut terkirim, jadi nilai aktif dikirim lewat input tersembunyi --}}
                        <input type="hidden" name="is_active" value="1">
                        <x-toggle value="1" :checked="true" disabled aria-describedby="akun-terkunci"
                                  label="Akun aktif" />
                        <p id="akun-terkunci" class="mt-1.5 flex items-start gap-1.5 text-xs text-muted">
                            <x-icon name="lock" class="mt-px h-3.5 w-3.5 shrink-0" /> {{ $accountLock }}
                        </p>
                    @else
                        <x-toggle name="is_active" value="1" :checked="$isActive"
                                  label="Akun aktif"
                                  description="Akun nonaktif tidak bisa masuk. Data dan riwayatnya tetap tersimpan." />
                    @endif
                    @error('is_active')
                        <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p>
                    @enderror
                </div>
            </x-form-modal>
        </div>

        {{-- Peran --}}
        <div x-data="{ addRoleOpen: {{ $errors->hasAny(['role', 'journal_id']) ? 'true' : 'false' }} }">
        <x-panel title="Peran">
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
                            <td class="px-5 py-4">
                                <span class="font-semibold text-ink">{{ $assignment->role->name }}</span>
                                @if ($roleLocks[$assignment->id] ?? null)
                                    <span class="mt-0.5 flex items-center gap-1 text-xs text-muted"><x-icon name="lock" class="h-3 w-3 shrink-0" /> {{ $roleLocks[$assignment->id] }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-ink-soft">{{ $assignment->journal?->name ?? 'Seluruh sistem' }}</td>
                            <td class="px-5 py-4">
                                @if ($assignment->status === 'active') <x-badge tone="ok">Aktif</x-badge>
                                @elseif ($assignment->status === 'pending') <x-badge tone="warn">Menunggu persetujuan</x-badge>
                                @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">@include('admin.partials.assignment-actions', ['assignment' => $assignment, 'lockReason' => $roleLocks[$assignment->id] ?? null])</td>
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
