<x-layouts.app title="Sampul Jurnal" heading="Profil Jurnal">
    <x-content-tabs :journal="$journal" active="cover" />

    <div class="space-y-stack">
        <x-panel title="Sampul jurnal">
            <div class="flex flex-col gap-6 p-panel sm:flex-row">
                <x-journal-cover :journal="$journal" size="lg" />

                <div class="min-w-0 flex-1 space-y-3">
                @if ($journal->cover_image)
                    <x-file-row name="Sampul jurnal" :thumb="$journal->coverUrl()" :url="$journal->coverUrl()" meta="Menggantikan gambar bawaan" badge="Terpasang"
                                :delete-action="route('journal.manage.cover.destroy', $journal)" confirm="Hapus sampul dan kembali ke gambar bawaan?" />
                @endif

                <form method="POST" action="{{ route('journal.manage.cover.update', $journal) }}" enctype="multipart/form-data" class="flex min-w-0 flex-1 flex-wrap items-start gap-3">
                    @csrf
                    <div class="min-w-0 flex-1 basis-64">
                        <x-file-upload submit :max-size="5 * 1024 * 1024" name="cover" label="Unggah sampul baru" accept=".jpg,.jpeg,.png,.webp"
                                      hint="JPG, PNG, atau WEBP. Maksimal 5 MB, minimal 300 × 400 piksel. Disarankan rasio 3:4 (potret); gambar dipotong otomatis agar pas." required />
                    </div>
                </form>
                </div>
            </div>
        </x-panel>
    </div>
</x-layouts.app>
