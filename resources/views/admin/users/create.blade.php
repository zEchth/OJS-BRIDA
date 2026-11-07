{{-- admin/users/create.blade.php --}}
<x-layouts.app title="Tambah Pengguna" heading="Tambah Pengguna">
    <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-6"
          x-data="{ dirty: false }" @input="dirty = true" @change="dirty = true">
        @csrf

        @if ($errors->any())
            <x-alert type="error" title="Ada isian yang perlu diperbaiki">
                <ul class="mt-1 list-disc space-y-0.5 pl-5">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <x-panel title="Data pengguna" subtitle="Pengguna akan menerima email berisi tautan untuk membuat password sendiri.">
            <div class="grid gap-5 p-5 md:grid-cols-2">
                <x-input name="name" label="Nama lengkap" required autofocus />
                <x-input name="email" type="email" label="Email" icon="mail" required />
                <div class="md:col-span-2"><x-input name="affiliation" label="Afiliasi / instansi" /></div>
            </div>
        </x-panel>

        <x-panel title="Peran awal (opsional)" subtitle="Peran tambahan bisa diatur kapan saja di halaman ubah pengguna.">
            <div class="grid gap-5 p-5 sm:grid-cols-2">
                <x-select name="role" label="Peran" placeholder="Tanpa peran" :options="$roleOptions" />
                <x-select name="journal_id" label="Jurnal" placeholder="Tidak perlu (Admin Sistem)" :options="$journalOptions"
                          hint="Wajib untuk semua peran kecuali Admin Sistem." />
            </div>
        </x-panel>

        <x-form-bar>
            <x-button variant="outline" :href="route('admin.users.index')">Batal</x-button>
            <x-button type="submit" variant="gold">Buat pengguna</x-button>
        </x-form-bar>
    </form>
</x-layouts.app>
