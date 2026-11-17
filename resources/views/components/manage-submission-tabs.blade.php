{{-- components/manage-submission-tabs.blade.php
     Tab untuk menu Naskah milik Admin Jurnal: Penugasan Editor (naskah berjalan, ganti Section Editor) dan Naskah Diterima (hentikan naskah).
     Props : journal, active (editors | accepted) --}}
@props(['journal', 'active' => 'editors'])

@php
    $tabs = [
        'editors'  => ['Penugasan Editor', 'journal.manage.editors.index'],
        'accepted' => ['Naskah Diterima', 'journal.manage.accepted.index'],
    ];
@endphp

<nav class="scroll-x-fancy mb-6 flex gap-1 border-b border-line" aria-label="Naskah">
    @foreach ($tabs as $key => [$label, $routeName])
        <a href="{{ route($routeName, $journal) }}"
           class="whitespace-nowrap border-b-2 px-4 py-3 text-sm font-semibold transition {{ $active === $key ? 'border-gold text-ink' : 'border-transparent text-muted hover:text-ink' }}"
           @if ($active === $key) aria-current="page" @endif>
            {{ $label }}
        </a>
    @endforeach
</nav>
