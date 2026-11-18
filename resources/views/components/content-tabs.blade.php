@props(['journal', 'active' => 'settings'])

@php
    $routes = [
        'settings'      => ['Umum', 'journal.manage.settings.edit'],
        'pages'         => ['Halaman', 'journal.manage.pages.index'],
        'team'          => ['Tim Editorial', 'journal.manage.team.index'],
        'announcements' => ['Pengumuman', 'journal.manage.announcements.index'],
        'flow'          => ['Alur Publikasi', 'journal.manage.flow.edit'],
        'requirements'  => ['Persyaratan & Template', 'journal.manage.requirements.index'],
        'crossref'      => ['Crossref & DOI', 'journal.manage.crossref.edit'],
        'links'         => ['Sidebar', 'journal.manage.links.index'],
        'cover'         => ['Sampul', 'journal.manage.cover.edit'],
    ];
    $tabs = array_map(fn (array $tab) => ['label' => $tab[0], 'url' => Route::has($tab[1]) ? route($tab[1], $journal) : null], $routes);
@endphp

<x-stat-grid :stats="\App\Support\JournalAdminStats::for($journal)" />

<x-tab-nav label="Pengaturan jurnal" :active="$active" class="mt-6" :tabs="$tabs" />
