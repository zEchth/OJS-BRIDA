{{-- settings/profile.blade.php --}}

<x-layouts.app title="Pengaturan" heading="Pengaturan">
    <x-settings-tabs active="profile" />

    <form method="POST" action="{{ route('settings.profile.update') }}"
          x-data="{
              name: @js((string) old('name', $user->name)),
              interests: @js((string) old('interests', $user->interests)),
              dirty: false,
              get tags() {
                  return this.interests.split(',').map(s => s.trim()).filter(Boolean).slice(0, 12);
              }
          }"
          @input="dirty = true" @change="dirty = true">
        @csrf
        @method('PUT')

        <x-panel title="Profil" subtitle="Informasi ini dipakai pada naskah dan membantu editor memilih reviewer.">
            {{-- Ringkasan identitas: ikut berubah saat nama diketik --}}
            <div class="flex items-center gap-4 border-b border-line-soft bg-linear-to-r from-gold-soft/70 to-transparent px-5 py-5">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-gold text-xl font-bold text-white ring-4 ring-gold/15"
                      x-text="(name || '?').trim().charAt(0).toUpperCase() || '?'" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div class="min-w-0">
                    <p class="truncate text-base font-bold tracking-tight text-ink" x-text="name || 'Nama lengkap'">{{ $user->name }}</p>
                    <p class="truncate text-sm text-ink/70">{{ $user->email }}</p>
                </div>
            </div>

            <div class="grid gap-5 p-5 md:grid-cols-2">
                <x-input size="compact" name="name" label="Nama lengkap" :value="$user->name" required autocomplete="name" x-model="name" />

                <x-input size="compact" name="email" type="email" label="Email" :value="$user->email" disabled
                         hint="Email dipakai untuk masuk dan belum dapat diubah di sini." />

                <x-input size="compact" name="affiliation" label="Afiliasi / instansi" :value="$user->affiliation" autocomplete="organization" />

                <x-select size="compact" name="country" label="Negara" :options="$countries" :value="$user->country" placeholder="Pilih negara" />

                <x-input size="compact" name="orcid" label="ORCID iD" :value="$user->orcid" placeholder="0000-0002-1825-0097" maxlength="19"
                         hint="Opsional. Format 0000-0000-0000-0000." />

                <div class="md:col-span-2">
                    <x-textarea size="compact" name="interests" label="Bidang keahlian / minat riset" rows="3" :value="$user->interests" x-model="interests"
                                hint="Pisahkan dengan koma. Dipakai editor untuk memilih reviewer." />

                    {{-- Pratinjau: setiap bidang tampil sebagai label --}}
                    <div x-show="tags.length" x-cloak class="mt-2.5 flex flex-wrap gap-1.5" aria-label="Pratinjau bidang keahlian">
                        <template x-for="tag in tags" :key="tag">
                            <span class="rounded-full bg-gold-soft px-2.5 py-1 text-xs font-semibold text-gold-dark ring-1 ring-inset ring-gold/25" x-text="tag"></span>
                        </template>
                    </div>
                </div>

                <div class="md:col-span-2"><x-textarea size="compact" name="bio" label="Biografi singkat" rows="4" :value="$user->bio" /></div>
            </div>

            <x-slot:footer>
                <div class="flex flex-wrap items-center gap-3">
                    <p class="flex items-center gap-2 text-sm font-medium text-ink" aria-live="polite">
                        <span x-show="dirty" x-cloak class="flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-gold" aria-hidden="true"></span>
                            Ada perubahan yang belum disimpan
                        </span>
                    </p>
                    <div class="ml-auto">
                        <x-button type="submit" variant="gold">Simpan perubahan</x-button>
                    </div>
                </div>
            </x-slot:footer>
        </x-panel>
    </form>
</x-layouts.app>
