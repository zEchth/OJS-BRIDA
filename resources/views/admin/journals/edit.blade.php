<x-layouts.app title="Ubah Jurnal" heading="Ubah Jurnal">
    <x-slot:actions>
        <div class="flex items-center gap-2">
            @if ($journal->isActive())
                <x-button variant="outline" size="sm" :href="route('journal.home', ['journal' => $journal])" target="_blank" rel="noopener">
                    <x-icon name="external-link" class="h-4 w-4" /> Lihat halaman publik
                </x-button>
            @endif
        </div>
    </x-slot:actions>

    @include('admin.journals._form', [
        'journal'     => $journal,
        'action'      => route('admin.journals.update', $journal),
        'method'      => 'PUT',
        'submitLabel' => 'Simpan perubahan',
        'cancelUrl'   => route('admin.journals.show', $journal),
    ])
</x-layouts.app>