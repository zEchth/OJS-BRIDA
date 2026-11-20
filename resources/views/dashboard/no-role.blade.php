{{-- dashboard/no-role.blade.php --}}
@php $rolesUrl = Route::has('settings.roles') ? route('settings.roles') : null; @endphp

<x-layouts.app title="Dasbor" heading="Dasbor">
    <x-empty-state title="Anda belum memiliki peran" icon="users" class="py-16">
        Akun Anda sudah aktif, tetapi belum terhubung ke jurnal mana pun.
        Pilih jurnal dan peran Anda (Author atau Reviewer) di halaman Pengaturan.

        <x-slot:actions>
            @if ($rolesUrl)
                <x-button variant="gold" :href="$rolesUrl">Pilih peran</x-button>
            @else
                <p class="text-xs text-ink-soft">Halaman Pengaturan segera tersedia.</p>
            @endif
        </x-slot:actions>
    </x-empty-state>
</x-layouts.app>
