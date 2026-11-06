<x-layouts.app title="Sampul Jurnal" heading="Halaman Jurnal">
    <x-content-tabs :journal="$journal" active="cover" />

    <div class="max-w-3xl space-y-6">
        <x-panel title="Sampul jurnal" subtitle="Tampil di beranda, hasil pencarian, dan halaman jurnal. Tanpa sampul, dipakai gambar bawaan berwarna.">
            <div class="flex flex-col gap-6 p-5 sm:flex-row">
                <x-journal-cover :journal="$journal" size="lg" />

                <form method="POST" action="{{ route('journal.manage.cover.update', $journal) }}" enctype="multipart/form-data" class="min-w-0 flex-1 space-y-4">
                    @csrf
                    <x-file-field name="cover" label="Unggah sampul baru" accept=".jpg,.jpeg,.png,.webp"
                                  hint="JPG, PNG, atau WEBP. Maksimal 2 MB, minimal 300 × 400 piksel. Disarankan rasio 3:4 (potret); gambar dipotong otomatis agar pas." required />
                    <x-button type="submit" variant="gold">Simpan sampul</x-button>
                </form>
            </div>
        </x-panel>

        @if ($journal->cover_image)
            <x-panel title="Hapus sampul">
                <form method="POST" action="{{ route('journal.manage.cover.destroy', $journal) }}"
                      onsubmit="return confirm('Hapus sampul dan kembali ke gambar bawaan?')"
                      class="flex flex-wrap items-center justify-between gap-4 p-5">
                    @csrf
                    @method('DELETE')
                    <p class="max-w-md text-sm text-ink/80">Berkas sampul dihapus dari penyimpanan.</p>
                    <x-button type="submit" variant="danger" size="sm"><x-icon name="trash" class="h-4 w-4" /> Hapus sampul</x-button>
                </form>
            </x-panel>
        @endif
    </div>
</x-layouts.app>
