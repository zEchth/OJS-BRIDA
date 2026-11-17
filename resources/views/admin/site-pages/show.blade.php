{{-- admin/site-pages/show.blade.php -- Detail halaman portal (hanya baca). Isi diubah lewat tombol Edit. --}}
<x-layouts.app :title="$page->title" heading="Halaman Portal">
    <x-slot:actions>
        <div class="flex items-center gap-2">
            <x-button variant="outline" size="sm" :href="route('admin.site-pages.index')">Kembali</x-button>
            <x-button variant="gold" size="sm" :href="route('admin.site-pages.edit', $page)">
                <x-icon name="pen-line" class="h-4 w-4" /> Edit
            </x-button>
        </div>
    </x-slot:actions>

    <div class="space-y-6">
        <x-panel title="Isi halaman">
            <dl class="grid gap-5 p-5 sm:grid-cols-2">
                <x-detail-item label="Judul halaman" :value="$page->title" />
                <x-detail-item label="Alamat halaman" :value="'/'.$page->slug" />
                <x-detail-item label="Status">
                    @if ($page->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                </x-detail-item>
                <x-detail-item label="Diperbarui" :value="\App\Support\Wita::format($page->updated_at, 'j M Y H.i')" />
            </dl>
        </x-panel>

        <x-panel title="Konten">
            <div class="p-5">
                @if (filled($html))
                    <div class="rich-content">{!! $html !!}</div>
                @else
                    <p class="text-sm text-muted">Konten belum diisi.</p>
                @endif
            </div>
        </x-panel>
    </div>
</x-layouts.app>
