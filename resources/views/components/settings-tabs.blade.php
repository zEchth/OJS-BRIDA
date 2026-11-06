{{-- components/settings-tabs.blade.php --}}
@props(['active' => 'profile'])

@php
    $tabs = [
        'profile'  => ['Profil', 'settings.profile'],
        'password' => ['Kata sandi', 'settings.password'],
        'roles'    => ['Peran dan jurnal', 'settings.roles'],
    ];
@endphp

<nav class="mb-6 flex gap-1 overflow-x-auto border-b border-line [scrollbar-width:none]" aria-label="Pengaturan">
    @foreach ($tabs as $key => [$label, $routeName])
        <a href="{{ route($routeName) }}"
           @if ($active === $key) aria-current="page" @endif
           class="relative -mb-px whitespace-nowrap rounded-t-md px-4 py-3 text-sm font-semibold transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 after:absolute after:inset-x-3 after:bottom-0 after:h-0.5 after:rounded-full after:bg-gold after:transition-transform after:duration-300 {{ $active === $key ? 'text-ink after:scale-x-100' : 'text-muted after:scale-x-0 hover:bg-sand/70 hover:text-ink hover:after:scale-x-100' }}">
            {{ $label }}
        </a>
    @endforeach
</nav>
