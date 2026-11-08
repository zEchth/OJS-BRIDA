@props(['journal', 'active' => 'settings'])

@php
    $tabs = [
        'settings'     => ['Umum', 'journal.manage.settings.edit'],
        'pages'        => ['Halaman', 'journal.manage.pages.index'],
        'team'         => ['Tim Editorial', 'journal.manage.team.index'],
        'announcements' => ['Pengumuman', 'journal.manage.announcements.index'],
        'flow'         => ['Alur Publikasi', 'journal.manage.flow.edit'],
        'requirements' => ['Persyaratan Pengiriman', 'journal.manage.requirements.index'],
        'templates'    => ['Template Manuskrip', 'journal.manage.templates.index'],
        'cover'        => ['Sampul', 'journal.manage.cover.edit'],
    ];
@endphp

<x-stat-grid :stats="\App\Support\JournalAdminStats::for($journal)" class="mb-6" />

<nav class="mb-6 flex gap-1 overflow-x-auto border-b border-line" aria-label="Pengaturan jurnal">
    @foreach ($tabs as $key => [$label, $routeName])
        @if (Route::has($routeName))
            <a href="{{ route($routeName, $journal) }}"
               class="-mb-px whitespace-nowrap border-b-2 px-4 py-3 text-sm font-semibold transition {{ $active === $key ? 'border-gold text-ink' : 'border-transparent text-muted hover:text-ink' }}"
               @if ($active === $key) aria-current="page" @endif>
                {{ $label }}
            </a>
        @else
            <span class="-mb-px flex cursor-not-allowed items-center gap-2 whitespace-nowrap border-b-2 border-transparent px-4 py-3 text-sm font-semibold text-muted/60" title="Segera tersedia">
                {{ $label }}
                <span class="text-[11px] font-semibold uppercase tracking-wide">segera</span>
            </span>
        @endif
    @endforeach
</nav>