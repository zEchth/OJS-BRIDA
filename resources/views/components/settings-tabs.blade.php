@props(['active' => 'profile'])

@php
    $tabs = [
        'profile'  => ['Profil', 'settings.profile'],
        'password' => ['Kata sandi', 'settings.password'],
        'roles'    => ['Peran dan jurnal', 'settings.roles'],
    ];
@endphp

<nav class="mb-6 flex gap-1 overflow-x-auto border-b border-line" aria-label="Pengaturan">
    @foreach ($tabs as $key => [$label, $routeName])
        <a href="{{ route($routeName) }}"
           class="-mb-px whitespace-nowrap border-b-2 px-4 py-3 text-sm font-semibold transition {{ $active === $key ? 'border-gold text-ink' : 'border-transparent text-muted hover:text-ink' }}"
           @if ($active === $key) aria-current="page" @endif>
            {{ $label }}
        </a>
    @endforeach
</nav>