<x-layouts.app title="Ubah Template" heading="Ubah Template">
    <x-slot:actions>
        <x-button size="sm" :href="route('journal.manage.templates.index', $journal)">&larr; Template Manuskrip</x-button>
    </x-slot:actions>

    @php
        $hasOld   = session()->hasOldInput();
        $isActive = $hasOld ? (bool) old('is_active') : (bool) $template->is_active;
    @endphp

    <div class="space-y-6">
        <form method="POST" action="{{ route('journal.manage.templates.update', [$journal, $template]) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <x-panel title="Data template">
                <div class="space-y-5 p-5">
                    <x-input size="compact" name="label" label="Label template" :value="$template->label" required />

                    <div class="grid gap-4 md:grid-cols-2">
                        <x-select size="compact" name="manuscript_type_id" label="Jenis naskah" :options="$types" :value="$template->manuscript_type_id" placeholder="Semua jenis" />
                        <x-select size="compact" name="language" label="Bahasa" :options="$languages" :value="$template->language" placeholder="Tidak ditentukan" />
                    </div>

                    <div>
                        <p class="mb-1.5 text-sm font-semibold text-ink">Berkas saat ini</p>
                        <a href="{{ route('journal.manage.templates.download', [$journal, $template]) }}" class="text-sm font-medium text-ink underline decoration-gold underline-offset-2">{{ $template->file_name }}</a>
                    </div>

                    <x-file-field name="file" label="Ganti berkas" accept=".docx,.doc,.odt,.rtf,.pdf"
                                  hint="Kosongkan bila berkas tidak diganti. Berkas lama dihapus saat berkas baru disimpan." />

                    <label class="flex items-start gap-3 text-sm text-ink">
                        <input type="checkbox" name="is_active" value="1" @checked($isActive) class="mt-0.5 h-4 w-4 rounded border-control accent-gold">
                        <span>
                            <span class="font-semibold">Template aktif</span>
                            <span class="block text-xs text-muted">Yang nonaktif tidak bisa diunduh publik.</span>
                        </span>
                    </label>
                </div>

                <div class="flex justify-end border-t border-line px-5 py-4">
                    <x-button type="submit" variant="gold">Simpan perubahan</x-button>
                </div>
            </x-panel>
        </form>

        <x-panel title="Hapus template">
            <form method="POST" action="{{ route('journal.manage.templates.destroy', [$journal, $template]) }}"
                  data-confirm="Hapus template ini beserta berkasnya secara permanen?"
                  class="flex flex-wrap items-center justify-between gap-4 p-5">
                @csrf
                @method('DELETE')
                <p class="max-w-md text-sm text-ink/80">Untuk menyembunyikan sementara, cukup nonaktifkan.</p>
                <x-button type="submit" variant="danger" size="sm"><x-icon name="trash" class="h-4 w-4" /> Hapus template</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>
