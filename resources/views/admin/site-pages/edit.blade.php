<x-layouts.app title="Ubah Halaman Portal" heading="Halaman Portal">
    <x-slot:actions>
        <x-button size="sm" :href="route('admin.site-pages.show', $page)">&larr; Detail halaman</x-button>
    </x-slot:actions>

    @php $isActive = session()->hasOldInput() ? (bool) old('is_active') : (bool) $page->is_active; @endphp

    <form method="POST" action="{{ route('admin.site-pages.update', $page) }}">
        @csrf
        @method('PUT')

        <x-panel title="Isi halaman">
            <div class="space-y-5 p-5">
                <x-input size="compact" name="title" label="Judul halaman" :value="$page->title" required />

                <div class="rounded-md bg-sand px-4 py-3 text-xs text-ink/80">
                    Alamat halaman: <strong>/{{ $page->slug }}</strong> <span class="text-muted">(tidak dapat diubah)</span>
                </div>

                <x-rich-editor name="content" label="Konten" :value="$page->content" :upload-url="route('admin.site-pages.image')" />

                <div>
                    <x-toggle name="is_active" value="1" :checked="$isActive" label="Halaman aktif" description="Tampil di situs publik. Konten tidak boleh kosong." />
                    @error('is_active')
                        <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t border-line px-5 py-4">
                <x-button variant="outline" :href="route('admin.site-pages.show', $page)">Batal</x-button>
                <x-button type="submit" variant="gold">Simpan halaman</x-button>
            </div>
        </x-panel>
    </form>
</x-layouts.app>
