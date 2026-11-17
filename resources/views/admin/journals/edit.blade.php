<x-layouts.app title="Ubah Jurnal" heading="Ubah Jurnal">
    <x-slot:actions>
        <div class="flex items-center gap-2">
            @if ($journal->isActive())
                <x-button variant="outline" size="sm" :href="route('journal.home', ['journal' => $journal])" target="_blank" rel="noopener">
                    <x-icon name="external-link" class="h-4 w-4" /> Lihat halaman publik
                </x-button>
            @endif
        </div>
    </x-slot:actions>

    @include('admin.journals._form', [
        'journal'     => $journal,
        'action'      => route('admin.journals.update', $journal),
        'method'      => 'PUT',
        'submitLabel' => 'Simpan perubahan',
    ])

    {{-- Staf jurnal --}}
    <div x-data="{ addStaffOpen: {{ $errors->hasAny(['email', 'role']) && old('email') !== null ? 'true' : 'false' }} }"
         x-on:keydown.escape.window="addStaffOpen = false">
    <x-panel class="mt-8" title="Staf jurnal"
             :subtitle="'Reviewer aktif: '.($memberCounts['reviewer'] ?? 0).'  ·  Author aktif: '.($memberCounts['author'] ?? 0)">
        <x-slot:actions>
            <x-button type="button" variant="gold" size="sm" x-on:click="addStaffOpen = true">
                <x-icon name="plus" class="h-4 w-4" /> Tambah staf
            </x-button>
        </x-slot:actions>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[0.6875rem] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th scope="col" class="px-5 py-3">Nama</th>
                        <th scope="col" class="px-5 py-3">Peran</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($staff as $assignment)
                        <tr class="hover:bg-cream/60">
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.users.edit', $assignment->user) }}" class="font-semibold text-ink hover:text-gold-dark">{{ $assignment->user->name }}</a>
                                <p class="text-xs text-muted">{{ $assignment->user->email }}</p>
                            </td>
                            <td class="px-5 py-4 text-ink/80">{{ $assignment->role->name }}</td>
                            <td class="px-5 py-4">
                                @if ($assignment->status === 'active') <x-badge tone="ok">Aktif</x-badge>
                                @elseif ($assignment->status === 'pending') <x-badge tone="warn">Menunggu</x-badge>
                                @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">@include('admin.partials.assignment-actions', ['assignment' => $assignment])</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-muted">Belum ada staf. Tambahkan Admin Jurnal dan Editor in Chief lewat tombol Tambah staf.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </x-panel>

    <x-form-modal model="addStaffOpen" title="Tambah staf" :action="route('admin.journals.staff.store', $journal)" submit="Tambah staf">
        <x-input size="compact" name="email" type="email" label="Email pengguna" placeholder="nama@instansi.go.id"
                 hint="Pengguna harus sudah punya akun." />
        <x-select size="compact" name="role" label="Peran" placeholder="Pilih peran" :options="$roleOptions" />
    </x-form-modal>
    </div>
</x-layouts.app>