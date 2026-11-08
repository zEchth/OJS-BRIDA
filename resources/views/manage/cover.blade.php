<x-layouts.app title="Sampul Jurnal" heading="Halaman Jurnal">
    <x-content-tabs :journal="$journal" active="cover" />

    <div class="space-y-6">
        <x-panel title="Sampul jurnal" subtitle="Tampil di beranda, hasil pencarian, dan halaman jurnal. Tanpa sampul, dipakai gambar bawaan berwarna.">
            <div class="flex flex-col gap-6 p-5 sm:flex-row">
                <x-journal-cover :journal="$journal" size="lg" />

                <form method="POST" action="{{ route('journal.manage.cover.update', $journal) }}" enctype="multipart/form-data" class="flex min-w-0 flex-1 flex-wrap items-start gap-3">
                    @csrf
                    <div class="min-w-0 flex-1 basis-64">
                        <x-file-field name="cover" label="Unggah sampul baru" accept=".jpg,.jpeg,.png,.webp"
                                      hint="JPG, PNG, atau WEBP. Maksimal 2 MB, minimal 300 × 400 piksel. Disarankan rasio 3:4 (potret); gambar dipotong otomatis agar pas." required />
                    </div>
                    <x-button type="submit" variant="gold" class="sm:mt-[1.625rem]">Simpan sampul</x-button>
                </form>
            </div>
        </x-panel>

        @if ($journal->cover_image)
            <x-panel title="Hapus sampul">
                <form method="POST" action="{{ route('journal.manage.cover.destroy', $journal) }}"
                      data-confirm="Hapus sampul dan kembali ke gambar bawaan?"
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
