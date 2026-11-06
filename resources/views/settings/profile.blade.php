<x-layouts.app title="Pengaturan" heading="Pengaturan">
    <x-settings-tabs active="profile" />

    <form method="POST" action="{{ route('settings.profile.update') }}" class="max-w-2xl">
        @csrf
        @method('PUT')

        <x-panel title="Profil" subtitle="Informasi ini dipakai pada naskah dan membantu editor memilih reviewer.">
            <div class="space-y-5 p-5">
                <x-input name="name" label="Nama lengkap" :value="$user->name" required autocomplete="name" />

                <x-input name="email" type="email" label="Email" :value="$user->email" disabled
                         hint="Email dipakai untuk masuk dan belum dapat diubah di sini." />

                <x-input name="affiliation" label="Afiliasi / instansi" :value="$user->affiliation" autocomplete="organization" />

                <x-select name="country" label="Negara" :options="$countries" :value="$user->country" placeholder="Pilih negara" />

                <x-input name="orcid" label="ORCID iD" :value="$user->orcid" placeholder="0000-0002-1825-0097"
                         hint="Opsional. Format 0000-0000-0000-0000." />

                <x-textarea name="interests" label="Bidang keahlian / minat riset" rows="3" :value="$user->interests"
                            hint="Pisahkan dengan koma. Dipakai editor untuk memilih reviewer." />

                <x-textarea name="bio" label="Biografi singkat" rows="4" :value="$user->bio" />
            </div>

            <div class="flex justify-end border-t border-line px-5 py-4">
                <x-button type="submit" variant="gold">Simpan perubahan</x-button>
            </div>
        </x-panel>
    </form>
</x-layouts.app>