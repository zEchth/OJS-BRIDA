<x-layouts.app title="Ubah Halaman" heading="Ubah Halaman">
    <x-slot:actions>
        <x-button variant="outline" size="sm" :href="route('journal.manage.pages.index', $journal)">&larr; Halaman Jurnal</x-button>
    </x-slot:actions>

    @php $isActive = session()->hasOldInput() ? (bool) old('is_active') : (bool) $page->is_active; @endphp

    <div class="max-w-4xl space-y-6">
        <form method="POST" action="{{ route('journal.manage.pages.update', [$journal, $page]) }}">
            @csrf
            @method('PUT')

            <x-panel title="Isi halaman">
                <div class="space-y-5 p-5">
                    <x-input name="title" label="Judul halaman" :value="$page->title" required />

                    <div class="rounded-md bg-sand px-4 py-3 text-xs text-ink/80">
                        Alamat halaman: <strong>/j/{{ $journal->slug }}/p/{{ $page->slug }}</strong>
                        <span class="text-muted">(tidak dapat diubah)</span>
                    </div>

                    <x-textarea name="content" label="Konten" rows="18" :value="$page->content" class="font-mono text-[13px]"
                                hint="Mendukung Markdown: ## Judul bagian, **tebal**, *miring*, daftar dengan tanda - atau 1., dan tautan [teks](https://alamat). HTML mentah tidak dipakai." />

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-input name="sort_order" type="number" label="Urutan di Quick Menu" :value="$page->sort_order" hint="Angka kecil tampil lebih dulu." />

                        <div class="flex items-center">
                            <div>
                                <label class="flex items-start gap-3 text-sm text-ink">
                                    <input type="checkbox" name="is_active" value="1" @checked($isActive) class="mt-0.5 h-4 w-4 rounded border-control accent-gold">
                                    <span>
                                        <span class="font-semibold">Halaman aktif</span>
                                        <span class="block text-xs text-muted">Tampil di situs publik. Konten tidak boleh kosong.</span>
                                    </span>
                                </label>
                                @error('is_active')
                                    <p class="mt-1 text-xs text-bad">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-line px-5 py-4">
                    @if ($journal->isActive() && $page->is_active)
                        <a href="{{ route('journal.page', [$journal, $page->slug]) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-gold hover:text-gold-dark">Lihat halaman publik →</a>
                    @else
                        <span></span>
                    @endif
                    <x-button type="submit" variant="gold">Simpan halaman</x-button>
                </div>
            </x-panel>
        </form>

        <x-panel title="Hapus halaman">
            <form method="POST" action="{{ route('journal.manage.pages.destroy', [$journal, $page]) }}"
                  onsubmit="return confirm('Hapus halaman ini secara permanen?')"
                  class="flex flex-wrap items-center justify-between gap-4 p-5">
                @csrf
                @method('DELETE')
                <p class="max-w-md text-sm text-ink/80">Halaman standar yang terhapus bisa dibuat lagi lewat tombol "Buat halaman standar".</p>
                <x-button type="submit" variant="danger" size="sm"><x-icon name="trash" class="h-4 w-4" /> Hapus halaman</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>