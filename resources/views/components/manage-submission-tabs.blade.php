{{-- components/manage-submission-tabs.blade.php
     Tab untuk menu Naskah milik Admin Jurnal: Penugasan Editor (naskah berjalan, ganti Section Editor) dan Naskah Diterima (hentikan naskah).
     Props : journal, active (editors | accepted) --}}
@props(['journal', 'active' => 'editors'])

<x-tab-nav label="Naskah" :active="$active" :tabs="[
    'editors'  => ['label' => 'Penugasan Editor', 'url' => route('journal.manage.editors.index', $journal)],
    'accepted' => ['label' => 'Naskah Diterima', 'url' => route('journal.manage.accepted.index', $journal)],
]" />
