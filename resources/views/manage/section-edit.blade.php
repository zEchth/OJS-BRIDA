<x-layouts.app title="Ubah Seksi" heading="Ubah Seksi">
    <x-slot:actions>
        <x-button variant="outline" size="sm" :href="route('journal.manage.structure', $journal)">&larr; Seksi & Jenis Naskah</x-button>
    </x-slot:actions>

    @php $isActive = session()->hasOldInput() ? (bool) old('is_active') : (bool) $section->is_active; @endphp

    <div class="max-w-3xl space-y-6">
        <form method="POST" action="{{ route('journal.manage.sections.update', [$journal, $section]) }}">
            @csrf
            @method('PUT')

            <x-panel title="Data seksi">
                <div class="space-y-5 p-5">
                    <x-input name="name" label="Nama seksi" :value="$section->name" required />
                    <x-textarea name="description" label="Deskripsi" rows="3" :value="$section->description" />

                    <label class="flex items-start gap-3 text-sm text-ink">
                        <input type="checkbox" name="is_active" value="1" @checked($isActive) class="mt-0.5 h-4 w-4 rounded border-line accent-gold">
                        <span>
                            <span class="font-semibold">Seksi aktif</span>
                            <span class="block text-xs text-muted">Seksi nonaktif tidak bisa dipilih author, naskah lama tetap aman.</span>
                        </span>
                    </label>
                </div>

                <div class="flex justify-end border-t border-line px-5 py-4">
                    <x-button type="submit" variant="gold">Simpan perubahan</x-button>
                </div>
            </x-panel>
        </form>

        <x-panel title="Section Editor" subtitle="EIC memilih Section Editor untuk naskah dari antara editor yang menangani seksi ini.">
            <div class="divide-y divide-line">
                @forelse ($section->editors as $editor)
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <div>
                            <p class="text-sm font-semibold text-ink">{{ $editor->name }}</p>
                            <p class="text-xs text-muted">{{ $editor->email }}</p>
                        </div>
                        <form method="POST" action="{{ route('journal.manage.sections.editors.destroy', [$journal, $section, $editor]) }}"
                              onsubmit="return confirm('Lepas {{ addslashes($editor->name) }} dari seksi ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-bad hover:underline">Lepas</button>
                        </form>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-muted">Belum ada Section Editor pada seksi ini.</p>
                @endforelse
            </div>

            <div class="border-t border-line p-5">
                @if (count($candidates) > 0)
                    <form method="POST" action="{{ route('journal.manage.sections.editors.store', [$journal, $section]) }}" class="grid gap-4 sm:grid-cols-3">
                        @csrf
                        <div class="sm:col-span-2">
                            <x-select name="user_id" label="Tambah Section Editor" placeholder="Pilih pengguna" :options="$candidates" />
                        </div>
                        <div class="flex items-start sm:pt-7">
                            <x-button type="submit" variant="gold">Tambahkan</x-button>
                        </div>
                    </form>
                @else
                    <p class="text-sm text-muted">
                        Tidak ada kandidat. Pengguna harus berperan Section Editor di jurnal ini terlebih dahulu, tambahkan lewat menu
                        <a href="{{ route('journal.manage.members.index', $journal) }}" class="font-semibold text-gold hover:text-gold-dark">Pengguna & Peran</a>.
                    </p>
                @endif
            </div>
        </x-panel>

        <x-panel title="Hapus seksi">
            <form method="POST" action="{{ route('journal.manage.sections.destroy', [$journal, $section]) }}"
                  onsubmit="return confirm('Hapus seksi ini secara permanen?')"
                  class="flex flex-wrap items-center justify-between gap-4 p-5">
                @csrf
                @method('DELETE')
                <p class="max-w-md text-sm text-ink/80">Hanya bisa dihapus bila belum ada naskah yang memakainya. Bila sudah dipakai, nonaktifkan saja.</p>
                <x-button type="submit" variant="danger" size="sm"><x-icon name="trash" class="h-4 w-4" /> Hapus seksi</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>