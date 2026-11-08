<x-layouts.app :title="$member->exists ? 'Ubah Anggota' : 'Tambah Anggota'" heading="Atur Jurnal">
    <x-slot:actions>
        <x-button size="sm" :href="route('journal.manage.team.index', $journal)">&larr; Tim Editorial</x-button>
    </x-slot:actions>

    <div class="space-y-6">
        <form method="POST" enctype="multipart/form-data"
              action="{{ $member->exists ? route('journal.manage.team.members.update', [$journal, $member]) : route('journal.manage.team.members.store', $journal) }}">
            @csrf
            @if ($member->exists) @method('PUT') @endif

            <x-panel :title="$member->exists ? 'Ubah anggota' : 'Anggota baru'">
                <div class="space-y-5 p-5">
                    <x-select size="compact" name="editorial_role_id" label="Peran" :options="$roles->pluck('name', 'id')->all()" :value="$member->editorial_role_id" required />
                    <x-input size="compact" name="name" label="Nama lengkap (beserta gelar)" :value="$member->name" required />
                    <x-input size="compact" name="affiliation" label="Afiliasi" :value="$member->affiliation" />

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-input size="compact" name="orcid" label="ORCID" :value="$member->orcid" placeholder="0000-0000-0000-0000" hint="Format 0000-0000-0000-0000." />
                        <x-input size="compact" name="email" type="email" label="Email" :value="$member->email" />
                    </div>

                    @php $showEmail = session()->hasOldInput() ? (bool) old('show_email') : (bool) $member->show_email; @endphp
                    <x-toggle name="show_email" value="1" :checked="$showEmail" label="Tampilkan email di halaman publik" description="Bawaannya tersembunyi demi privasi." />

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                        @if ($member->photoUrl())
                            <img src="{{ $member->photoUrl() }}" alt="Foto {{ $member->name }}" class="h-24 w-24 shrink-0 rounded-full object-cover">
                        @endif
                        <div class="min-w-0 flex-1 space-y-3">
                            <x-file-field name="photo" label="Foto" accept=".jpg,.jpeg,.png,.webp" hint="JPG, PNG, atau WEBP, maksimal 5 MB. Tanpa foto, tampil avatar berinisial." />
                            @if ($member->photoUrl())
                                <x-toggle name="remove_photo" value="1" label="Hapus foto saat ini" />
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-line px-5 py-4">
                    <x-button type="submit" variant="gold">Simpan anggota</x-button>
                </div>
            </x-panel>
        </form>

        @if ($member->exists)
            <x-panel title="Hapus anggota">
                <form method="POST" action="{{ route('journal.manage.team.members.destroy', [$journal, $member]) }}"
                      data-confirm="Hapus anggota ini secara permanen?" class="flex flex-wrap items-center justify-between gap-4 p-5">
                    @csrf @method('DELETE')
                    <p class="max-w-md text-sm text-ink/80">Foto anggota ikut dihapus dari penyimpanan.</p>
                    <x-button type="submit" variant="danger" size="sm"><x-icon name="trash" class="h-4 w-4" /> Hapus anggota</x-button>
                </form>
            </x-panel>
        @endif
    </div>
</x-layouts.app>
