<x-layouts.app title="Ubah Pengguna" heading="Ubah Pengguna">
    <x-slot:actions>
        <x-button variant="outline" size="sm" :href="route('admin.users.index')">&larr; Semua pengguna</x-button>
    </x-slot:actions>

    <div class="grid gap-6 xl:grid-cols-5">
        {{-- Data pengguna --}}
        <div class="space-y-6 xl:col-span-2">
            <form method="POST" action="{{ route('admin.users.update', $user) }}">
                @csrf
                @method('PUT')

                <x-panel title="Data pengguna">
                    <div class="space-y-5 p-5">
                        <x-input name="name" label="Nama lengkap" :value="$user->name" required />
                        <x-input name="email" type="email" label="Email" :value="$user->email" required />
                        <x-input name="affiliation" label="Afiliasi / instansi" :value="$user->affiliation" />

                        @php $isActive = session()->hasOldInput() ? (bool) old('is_active') : (bool) $user->is_active; @endphp
                        <div>
                            <label class="flex items-start gap-3 text-sm text-ink">
                                <input type="checkbox" name="is_active" value="1" @checked($isActive) class="mt-0.5 h-4 w-4 rounded border-line accent-gold">
                                <span>
                                    <span class="font-semibold">Akun aktif</span>
                                    <span class="block text-xs text-muted">Akun nonaktif tidak bisa masuk. Data dan riwayatnya tetap tersimpan.</span>
                                </span>
                            </label>
                            @error('is_active')
                                <p class="mt-1 text-xs text-bad">{{ $message }}</p>
                            @enderror
                        </div>

                        <p class="text-xs text-muted">
                            Terakhir masuk: {{ $user->last_login_at?->translatedFormat('d M Y H:i') ?? 'belum pernah' }}
                        </p>
                    </div>

                    <div class="flex justify-end border-t border-line px-5 py-4">
                        <x-button type="submit" variant="gold">Simpan perubahan</x-button>
                    </div>
                </x-panel>
            </form>

            <x-panel title="Keamanan">
                <form method="POST" action="{{ route('admin.users.reset-link', $user) }}" class="flex items-center justify-between gap-4 p-5">
                    @csrf
                    <p class="text-sm text-ink/80">Kirim email berisi tautan agar pengguna mengatur ulang passwordnya.</p>
                    <x-button type="submit" variant="outline" size="sm" class="shrink-0">
                        <x-icon name="mail" class="h-4 w-4" /> Kirim tautan
                    </x-button>
                </form>
            </x-panel>
        </div>

        {{-- Peran --}}
        <x-panel class="xl:col-span-3" title="Peran" subtitle="Peran yang aktif dapat dipilih pengguna lewat kartu pengguna di sidebar.">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-sand text-[11px] font-bold uppercase tracking-wide text-ink/80">
                        <tr>
                            <th class="px-5 py-3">Peran</th>
                            <th class="px-5 py-3">Jurnal</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($assignments as $assignment)
                            <tr class="hover:bg-cream/60">
                                <td class="px-5 py-4 font-semibold text-ink">{{ $assignment->role->name }}</td>
                                <td class="px-5 py-4 text-ink/80">{{ $assignment->journal?->name ?? 'Seluruh sistem' }}</td>
                                <td class="px-5 py-4">
                                    @if ($assignment->status === 'active') <x-badge tone="ok">Aktif</x-badge>
                                    @elseif ($assignment->status === 'pending') <x-badge tone="warn">Menunggu persetujuan</x-badge>
                                    @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                                </td>
                                <td class="px-5 py-4">@include('admin.partials.assignment-actions', ['assignment' => $assignment])</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-muted">Pengguna ini belum memiliki peran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <form method="POST" action="{{ route('admin.users.assignments.store', $user) }}" class="grid gap-4 border-t border-line p-5 sm:grid-cols-3">
                @csrf
                <x-select name="role" label="Peran" placeholder="Pilih peran" :options="$roleOptions" />
                <x-select name="journal_id" label="Jurnal" placeholder="Tidak perlu (Admin Sistem)" :options="$journalOptions" />
                <div class="flex items-start sm:pt-7">
                    <x-button type="submit" variant="gold">Tambah peran</x-button>
                </div>
            </form>
        </x-panel>
    </div>
</x-layouts.app>