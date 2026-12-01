{{-- components/settings-tabs.blade.php -- Tab halaman Pengaturan akun: Profil, Peran dan jurnal. Props : active (profile | roles). --}}
@props(['active' => 'profile'])

<x-tab-nav label="Pengaturan" :active="$active" :tabs="[
    'profile' => ['label' => 'Profil', 'url' => route('settings.profile')],
    'roles'   => ['label' => 'Peran dan jurnal', 'url' => route('settings.roles')],
]" />
