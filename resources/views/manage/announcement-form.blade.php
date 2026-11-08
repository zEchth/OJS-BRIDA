<x-layouts.app :title="$announcement->exists ? 'Ubah Pengumuman' : 'Pengumuman Baru'" heading="Atur Jurnal">
    <x-slot:actions>
        <x-button size="sm" :href="route('journal.manage.announcements.index', $journal)">&larr; Pengumuman</x-button>
    </x-slot:actions>

    @php
        $toLocal = fn ($moment) => $moment?->copy()->setTimezone(\App\Support\Wita::TIMEZONE)->format('Y-m-d\TH:i');
        $status  = old('status', $announcement->is_published ? 'published' : 'draft');
        $pinned  = session()->hasOldInput() ? (bool) old('is_pinned') : (bool) $announcement->is_pinned;
    @endphp

    <div class="space-y-6">
        <form method="POST" enctype="multipart/form-data"
              action="{{ $announcement->exists ? route('journal.manage.announcements.update', [$journal, $announcement]) : route('journal.manage.announcements.store', $journal) }}">
            @csrf
            @if ($announcement->exists) @method('PUT') @endif

            <x-panel :title="$announcement->exists ? 'Ubah pengumuman' : 'Pengumuman baru'">
                <div class="space-y-5 p-5">
                    <x-input size="compact" name="title" label="Judul" :value="$announcement->title" required />

                    <x-rich-editor name="content" label="Isi pengumuman" :value="$announcement->content"
                                   :upload-url="route('journal.manage.pages.image', $journal)" />

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-select size="compact" name="status" label="Status" :options="['draft' => 'Draf (tidak tampil)', 'published' => 'Terbit']" :value="$status" required />
                        <div class="sm:pt-[27px]">
                            <x-toggle name="is_pinned" value="1" :checked="$pinned" label="Sematkan di paling atas" />
                        </div>
                        <x-input size="compact" name="published_at" type="datetime-local" label="Tanggal terbit (WITA)" :value="$toLocal($announcement->published_at)"
                                 hint="Kosongkan untuk terbit sekarang. Isi tanggal mendatang untuk menjadwalkan." />
                        <x-input size="compact" name="expires_at" type="datetime-local" label="Kedaluwarsa (WITA, opsional)" :value="$toLocal($announcement->expires_at)"
                                 hint="Setelah waktu ini pengumuman tidak tampil lagi." />
                    </div>

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                        @if ($announcement->exists && $announcement->cover_image)
                            <p class="shrink-0 rounded-md bg-sand px-3 py-2 text-xs text-ink/80">Sampul terpasang</p>
                        @endif
                        <div class="min-w-0 flex-1 space-y-3">
                            <x-file-field name="cover" label="Gambar sampul (opsional)" accept=".jpg,.jpeg,.png,.webp" hint="JPG, PNG, atau WEBP, maksimal 5 MB." />
                            @if ($announcement->exists && $announcement->cover_image)
                                <x-toggle name="remove_cover" value="1" label="Hapus sampul saat ini" />
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-line px-5 py-4">
                    <x-button type="submit" variant="gold">Simpan pengumuman</x-button>
                </div>
            </x-panel>
        </form>

        @if ($announcement->exists)
            <x-panel title="Hapus pengumuman">
                <form method="POST" action="{{ route('journal.manage.announcements.destroy', [$journal, $announcement]) }}"
                      data-confirm="Hapus pengumuman ini secara permanen?" class="flex flex-wrap items-center justify-between gap-4 p-5">
                    @csrf @method('DELETE')
                    <p class="max-w-md text-sm text-ink/80">Pengumuman dan sampulnya dihapus permanen.</p>
                    <x-button type="submit" variant="danger" size="sm"><x-icon name="trash" class="h-4 w-4" /> Hapus pengumuman</x-button>
                </form>
            </x-panel>
        @endif
    </div>
</x-layouts.app>
