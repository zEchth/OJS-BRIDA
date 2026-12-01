{{-- components/content-tabs.blade.php
     Navigasi pengaturan jurnal. Tiga grup menurut tujuan (Profil Jurnal, Situs Publik, Pengiriman Naskah) menjadi menu
     sidebar (App\Support\Navigation); tab grupnya hanya tampil di bawah lg, tempat sidebar tersembunyi. Di bawahnya
     sub-menu halaman di grup yang aktif (pil hanya di bawah lg). Kartu ringkasan hanya tampil di halaman Umum.
     Props : journal, active (key halaman: settings, cover, crossref, pages, announcements, team, links, structure, flow, requirements). --}}
@props(['journal', 'active' => 'settings'])

@php
    $groups = [
        'profile' => ['Profil Jurnal', [
            'settings' => ['Umum', 'journal.manage.settings.edit'],
            'cover'    => ['Sampul', 'journal.manage.cover.edit'],
            'crossref' => ['Crossref & DOI', 'journal.manage.crossref.edit'],
        ]],
        'site' => ['Situs Publik', [
            'pages'         => ['Halaman', 'journal.manage.pages.index'],
            'announcements' => ['Pengumuman', 'journal.manage.announcements.index'],
            'team'          => ['Tim Editorial', 'journal.manage.team.index'],
            'links'         => ['Sidebar', 'journal.manage.links.index'],
        ]],
        'submission' => ['Pengiriman Naskah', [
            'structure'    => ['Seksi & Jenis Naskah', 'journal.manage.structure'],
            'flow'         => ['Alur Publikasi', 'journal.manage.flow.edit'],
            'requirements' => ['Persyaratan & Template', 'journal.manage.requirements.index'],
        ]],
    ];

    $pageUrl = fn (string $routeName) => Route::has($routeName) ? route($routeName, $journal) : null;

    $activeGroup = collect($groups)->search(fn (array $group) => array_key_exists($active, $group[1])) ?: 'profile';

    $tabs = collect($groups)->map(fn (array $group) => [
        'label' => $group[0],
        'url'   => $pageUrl(reset($group[1])[1]),
    ])->all();

    $subPages = $groups[$activeGroup][1];
@endphp

@if ($active === 'settings')
    <div class="mb-6">
        <x-stat-grid :stats="\App\Support\JournalAdminStats::for($journal)" />
    </div>
@endif

<x-tab-nav label="Pengaturan jurnal" :active="$activeGroup" class="mb-4! lg:hidden" :tabs="$tabs" />

{{-- Tingkat kedua: bergaris bawah seperti tab lain di layar lebar; di bawah lg pil, karena tab grup ada di atasnya --}}
<x-tab-nav :label="$groups[$activeGroup][0]" :active="$active" pill-below-lg
           :tabs="collect($subPages)->map(fn (array $page) => ['label' => $page[0], 'url' => $pageUrl($page[1])])->all()" />
