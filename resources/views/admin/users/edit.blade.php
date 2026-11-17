{{-- admin/users/edit.blade.php -- Form ubah data akun. Peran dikelola di halaman detail. --}}
<x-layouts.app title="Ubah Pengguna" heading="Ubah Pengguna">
    @php $isActive = session()->hasOldInput() ? (bool) old('is_active') : (bool) $user->is_active; @endphp

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="max-w-2xl"
          x-data="{ name: @js((string) old('name', $user->name)) }">
        @csrf
        @method('PUT')

        <x-panel title="Data pengguna">
            <div class="flex items-center gap-4 border-b border-line-soft bg-linear-to-r from-gold-soft/70 to-transparent px-5 py-5">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-gold text-xl font-bold text-ink ring-4 ring-gold/15"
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
                <div class="flex justify-end gap-3">
                    <x-button variant="outline" :href="route('admin.users.show', $user)">Batal</x-button>
                    <x-button type="submit" variant="gold">Simpan perubahan</x-button>
                </div>
            </x-slot:footer>
        </x-panel>
    </form>
</x-layouts.app>
