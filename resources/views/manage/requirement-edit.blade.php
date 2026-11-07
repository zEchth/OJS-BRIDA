<x-layouts.app title="Ubah Persyaratan" heading="Ubah Persyaratan">
    <x-slot:actions>
        <x-button variant="outline" size="sm" :href="route('journal.manage.requirements.index', $journal)">&larr; Persyaratan Pengiriman</x-button>
    </x-slot:actions>

    @php
        $hasOld     = session()->hasOldInput();
        $isRequired = $hasOld ? (bool) old('is_required') : (bool) $requirement->is_required;
        $isActive   = $hasOld ? (bool) old('is_active') : (bool) $requirement->is_active;
    @endphp

    <div class="max-w-3xl space-y-6">
        <form method="POST" action="{{ route('journal.manage.requirements.update', [$journal, $requirement]) }}">
            @csrf
            @method('PUT')

            <x-panel title="Data persyaratan">
                <div class="space-y-5 p-5">
                    <x-textarea name="content" label="Isi persyaratan" rows="5" :value="$requirement->content" required />

                    <label class="flex items-start gap-3 text-sm text-ink">
                        <input type="checkbox" name="is_required" value="1" @checked($isRequired) class="mt-0.5 h-4 w-4 rounded border-control accent-gold">
                        <span>
                            <span class="font-semibold">Wajib dicentang author</span>
                            <span class="block text-xs text-muted">Bila dimatikan, butir ini tetap tampil tetapi boleh dilewati.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-3 text-sm text-ink">
                        <input type="checkbox" name="is_active" value="1" @checked($isActive) class="mt-0.5 h-4 w-4 rounded border-control accent-gold">
                        <span>
                            <span class="font-semibold">Persyaratan aktif</span>
                            <span class="block text-xs text-muted">Yang nonaktif tidak ditampilkan kepada author.</span>
                        </span>
                    </label>
                </div>

                <div class="flex justify-end border-t border-line px-5 py-4">
                    <x-button type="submit" variant="gold">Simpan perubahan</x-button>
                </div>
            </x-panel>
        </form>

        <x-panel title="Hapus persyaratan">
            <form method="POST" action="{{ route('journal.manage.requirements.destroy', [$journal, $requirement]) }}"
                  onsubmit="return confirm('Hapus persyaratan ini secara permanen?')"
                  class="flex flex-wrap items-center justify-between gap-4 p-5">
                @csrf
                @method('DELETE')
                <p class="max-w-md text-sm text-ink/80">Untuk menyembunyikan sementara, cukup nonaktifkan.</p>
                <x-button type="submit" variant="danger" size="sm"><x-icon name="trash" class="h-4 w-4" /> Hapus persyaratan</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>