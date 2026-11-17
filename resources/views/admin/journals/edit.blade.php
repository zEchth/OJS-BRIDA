<x-layouts.app title="Ubah Jurnal" heading="Ubah Jurnal">
    @include('admin.journals._form', [
        'journal'     => $journal,
        'action'      => route('admin.journals.update', $journal),
        'method'      => 'PUT',
        'submitLabel' => 'Simpan perubahan',
        'cancelUrl'   => route('admin.journals.show', $journal),
    ])
</x-layouts.app>