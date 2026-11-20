{{-- admin/site-pages/show.blade.php -- Detail halaman portal (hanya baca). Isi diubah lewat tombol Edit (panel samping). --}}
@php $isActive = session()->hasOldInput() ? (bool) old('is_active') : (bool) $page->is_active; @endphp
<x-layouts.app :title="$page->title" heading="Halaman Portal">
    <x-slot:actions>
        <div class="flex items-center gap-2">
            <x-button variant="outline" size="sm" :href="route('admin.site-pages.index')">Kembali</x-button>
            <x-button type="button" variant="gold" size="sm" x-on:click="$dispatch('open-edit')">
                <x-icon name="pen-line" class="h-4 w-4" /> Edit
            </x-button>
        </div>
    </x-slot:actions>

    <div class="space-y-stack" x-data="{ editOpen: {{ $errors->any() ? 'true' : 'false' }} }" x-on:open-edit.window="editOpen = true">
        <x-panel title="Isi halaman">
            <dl class="grid gap-5 p-panel sm:grid-cols-2">
                <x-detail-item label="Judul halaman" :value="$page->title" />
                <x-detail-item label="Alamat halaman" :value="'/'.$page->slug" />
                <x-detail-item label="Status">
                    @if ($page->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                </x-detail-item>
                <x-detail-item label="Diperbarui" :value="\App\Support\Wita::format($page->updated_at, 'j M Y H.i')" />
                @if ($page->isPrivacyPolicy())
                    <x-detail-item label="Berlaku sejak" :value="$page->effective_at ? \App\Support\Wita::format($page->effective_at, 'j M Y H.i') : 'Belum berlaku (aktifkan halaman untuk memberlakukan)'" />
                    <x-detail-item label="Pengguna yang sudah menyetujui versi ini" :value="$page->effective_at ? number_format($consentCount).' dari '.number_format($userCount).' pengguna' : '-'" />
                @endif
            </dl>
        </x-panel>

        <x-panel title="Konten">
            <div class="p-panel">
                @if (filled($html))
                    <div class="rich-content">{!! $html !!}</div>
                @else
                    <p class="text-sm text-muted">Konten belum diisi.</p>
                @endif
            </div>
        </x-panel>

        <x-side-panel model="editOpen" title="Ubah halaman portal" :action="route('admin.site-pages.update', $page)" method="PUT" submit="Simpan halaman">
            <x-input size="compact" name="title" label="Judul halaman" :value="$page->title" required />

            <div class="rounded-md bg-sand px-4 py-3 text-xs text-ink-soft">
                Alamat halaman: <strong>/{{ $page->slug }}</strong> <span class="text-muted">(tidak dapat diubah)</span>
            </div>

            <x-rich-editor name="content" label="Konten" :value="$page->content" :upload-url="route('admin.site-pages.image')" />

            <div>
                <x-toggle name="is_active" value="1" :checked="$isActive" label="Halaman aktif"
                          :description="$page->isPrivacyPolicy()
                              ? 'Tampil di situs publik. Saat pertama diaktifkan, kebijakan mulai berlaku: pendaftar baru wajib menyetujuinya dan pengguna lama diminta menyetujuinya saat masuk.'
                              : 'Tampil di situs publik. Konten tidak boleh kosong.'" />
                @error('is_active')
                    <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p>
                @enderror
            </div>

            @if ($page->isPrivacyPolicy() && $page->effective_at)
                <x-checkbox name="require_reacceptance" value="1" :checked="(bool) old('require_reacceptance')"
                            label="Perubahan penting: minta semua pengguna menyetujui ulang"
                            description="Tanggal berlaku diperbarui ke saat ini, dan setiap pengguna diminta menyetujui versi baru saat masuk berikutnya. Biarkan kosong untuk perbaikan kecil (salah ketik, tautan)." />
            @endif
        </x-side-panel>
    </div>
</x-layouts.app>
