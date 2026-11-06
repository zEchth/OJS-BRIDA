<x-layouts.app title="Ubah Jenis Naskah" heading="Ubah Jenis Naskah">
    <x-slot:actions>
        <x-button variant="outline" size="sm" :href="route('journal.manage.structure', $journal)">&larr; Seksi & Jenis Naskah</x-button>
    </x-slot:actions>

    @php $isActive = session()->hasOldInput() ? (bool) old('is_active') : (bool) $type->is_active; @endphp

    <div class="max-w-3xl space-y-6">
        <form method="POST" action="{{ route('journal.manage.types.update', [$journal, $type]) }}">
            @csrf
            @method('PUT')

            <x-panel title="Data jenis naskah">
                <div class="space-y-5 p-5">
                    <x-input name="name" label="Nama jenis naskah" :value="$type->name" required />
                    <x-textarea name="description" label="Deskripsi" rows="3" :value="$type->description" />

                    <label class="flex items-start gap-3 text-sm text-ink">
                        <input type="checkbox" name="is_active" value="1" @checked($isActive) class="mt-0.5 h-4 w-4 rounded border-line accent-gold">
                        <span>
                            <span class="font-semibold">Jenis naskah aktif</span>
                            <span class="block text-xs text-muted">Yang nonaktif tidak bisa dipilih author, naskah lama tetap aman.</span>
                        </span>
                    </label>
                </div>

                <div class="flex justify-end border-t border-line px-5 py-4">
                    <x-button type="submit" variant="gold">Simpan perubahan</x-button>
                </div>
            </x-panel>
        </form>

        <x-panel title="Hapus jenis naskah">
            <form method="POST" action="{{ route('journal.manage.types.destroy', [$journal, $type]) }}"
                  onsubmit="return confirm('Hapus jenis naskah ini secara permanen?')"
                  class="flex flex-wrap items-center justify-between gap-4 p-5">
                @csrf
                @method('DELETE')
                <p class="max-w-md text-sm text-ink/80">Hanya bisa dihapus bila belum ada naskah yang memakainya. Bila sudah dipakai, nonaktifkan saja.</p>
                <x-button type="submit" variant="danger" size="sm"><x-icon name="trash" class="h-4 w-4" /> Hapus jenis naskah</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>