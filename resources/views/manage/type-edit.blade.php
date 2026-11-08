{{-- manage/type-edit.blade.php --}}
<x-layouts.app title="Ubah Jenis Naskah" heading="Ubah Jenis Naskah">
    <x-slot:actions>
        <x-button variant="outline" size="sm" :href="route('journal.manage.structure', $journal)">
            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
            Seksi & Jenis Naskah
        </x-button>
    </x-slot:actions>

    @php $isActive = session()->hasOldInput() ? (bool) old('is_active') : (bool) $type->is_active; @endphp

    <div class="space-y-6">
        <form method="POST" action="{{ route('journal.manage.types.update', [$journal, $type]) }}">
            @csrf
            @method('PUT')

            <x-panel title="Data jenis naskah">
                <div class="space-y-5 p-5">
                    <x-input size="compact" name="name" label="Nama jenis naskah" :value="$type->name" required />
                    <x-textarea size="compact" name="description" label="Deskripsi" rows="3" :value="$type->description" />

                    <x-toggle name="is_active" value="1" :checked="$isActive"
                              label="Jenis naskah aktif"
                              description="Yang nonaktif tidak bisa dipilih author, naskah lama tetap aman." />
                </div>

                <x-slot:footer>
                    <div class="flex justify-end">
                        <x-button type="submit" variant="gold">Simpan perubahan</x-button>
                    </div>
                </x-slot:footer>
            </x-panel>
        </form>

        <x-panel title="Hapus jenis naskah" class="border-bad/30">
            <form method="POST" action="{{ route('journal.manage.types.destroy', [$journal, $type]) }}"
                  data-confirm="Hapus jenis naskah ini secara permanen?"
                  class="flex flex-wrap items-center justify-between gap-4 p-5">
                @csrf
                @method('DELETE')
                <p class="max-w-md text-sm text-ink/80">Hanya bisa dihapus bila belum ada naskah yang memakainya. Bila sudah dipakai, nonaktifkan saja.</p>
                <x-button type="submit" variant="danger" size="sm"><x-icon name="trash" class="h-4 w-4" /> Hapus jenis naskah</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>
