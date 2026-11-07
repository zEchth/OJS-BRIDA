{{-- admin/users/edit.blade.php --}}
<x-layouts.app title="Ubah Pengguna" heading="Ubah Pengguna">
    <x-slot:actions>
        <x-button variant="outline" size="sm" :href="route('admin.users.index')">
            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
            Semua pengguna
        </x-button>
    </x-slot:actions>

    @php $isActive = session()->hasOldInput() ? (bool) old('is_active') : (bool) $user->is_active; @endphp

    <div class="grid items-start gap-6 xl:grid-cols-5">
        {{-- Data pengguna --}}
        <div class="space-y-6 xl:col-span-2">
            <form method="POST" action="{{ route('admin.users.update', $user) }}"
                  x-data="{ name: @js((string) old('name', $user->name)) }">
                @csrf
                @method('PUT')

                <x-panel title="Data pengguna">
                    {{-- Ringkasan identitas: nama ikut berubah saat diketik --}}
                    <div class="flex items-center gap-4 border-b border-line-soft bg-linear-to-r from-gold-soft/70 to-transparent px-5 py-5">
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-gold text-xl font-bold text-white ring-4 ring-gold/15"
                              x-text="(name || '?').trim().charAt(0).toUpperCase() || '?'" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        <div class="min-w-0">
                            <p class="truncate text-base font-bold tracking-tight text-ink" x-text="name || 'Nama lengkap'">{{ $user->name }}</p>
                            <p class="mt-0.5 text-xs text-ink/70">
                                Terakhir masuk: {{ \App\Support\Wita::format($user->last_login_at, 'd M Y H:i') ?? 'belum pernah' }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-5 p-5">
                        <x-input name="name" label="Nama lengkap" :value="$user->name" required x-model="name" />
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
                    </div>

                    <x-slot:footer>
                        <div class="flex justify-end">
                            <x-button type="submit" variant="gold">Simpan perubahan</x-button>
                        </div>
                    </x-slot:footer>
                </x-panel>
            </form>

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
        <x-panel class="xl:col-span-3" title="Peran" subtitle="Peran yang aktif dapat dipilih pengguna lewat kartu pengguna di sidebar.">
            @if (count($assignments) === 0)
                <div class="p-5">
                    <x-empty-state title="Belum ada peran" icon="users">
                        Pengguna ini belum memiliki peran. Tambahkan lewat formulir di bawah.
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
                                @if ($assignment->status === 'active') <x-badge tone="ok" :dot="true">Aktif</x-badge>
                                @elseif ($assignment->status === 'pending') <x-badge tone="warn" :dot="true">Menunggu persetujuan</x-badge>
                                @else <x-badge tone="neutral" :dot="true">Nonaktif</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">@include('admin.partials.assignment-actions', ['assignment' => $assignment])</td>
                        </tr>
                    @endforeach
                </x-table>
            @endif

            <x-slot:footer>
                <form method="POST" action="{{ route('admin.users.assignments.store', $user) }}" class="grid gap-4 py-1 sm:grid-cols-3">
                    @csrf
                    <x-select name="role" label="Peran" placeholder="Pilih peran" :options="$roleOptions" />
                    <x-select name="journal_id" label="Jurnal" placeholder="Tidak perlu (Admin Sistem)" :options="$journalOptions" />
                    <div class="flex items-start sm:pt-[26px]">
                        <x-button type="submit" variant="gold">Tambah peran</x-button>
                    </div>
                </form>
            </x-slot:footer>
        </x-panel>
    </div>
</x-layouts.app>
