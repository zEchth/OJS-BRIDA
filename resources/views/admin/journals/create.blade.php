<x-layouts.app title="Tambah Jurnal" heading="Tambah Jurnal Baru">
    @include('admin.journals._form', [
        'journal'     => $journal,
        'action'      => route('admin.journals.store'),
        'method'      => 'POST',
        'submitLabel' => 'Buat jurnal',
    ])
</x-layouts.app>