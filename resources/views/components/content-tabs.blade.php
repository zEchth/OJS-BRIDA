{{-- components/content-tabs.blade.php
     Navigasi pengaturan jurnal. Tiga grup menurut tujuan (Profil Jurnal, Situs Publik, Pengiriman Naskah) menjadi menu
     sidebar (App\Support\Navigation); tab grupnya hanya tampil di bawah lg, tempat sidebar tersembunyi. Di bawahnya
     sub-menu pil berisi halaman di grup yang aktif. Kartu ringkasan hanya tampil di halaman Umum.
     Props : journal, active (key halaman: settings, cover, crossref, pages, announcements, team, links, flow, requirements). --}}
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

<nav class="scroll-x-fancy mb-6 flex gap-2" aria-label="{{ $groups[$activeGroup][0] }}">
    @foreach ($subPages as $key => [$label, $routeName])
        <a href="{{ $pageUrl($routeName) }}"
           @if ($active === $key) aria-current="page" @endif
           class="whitespace-nowrap rounded-full px-3.5 py-1.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 {{ $active === $key ? 'bg-navy text-white' : 'bg-sand text-ink-soft hover:bg-line hover:text-ink' }}">
            {{ $label }}
        </a>
    @endforeach
</nav>
