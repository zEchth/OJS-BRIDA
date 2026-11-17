{{-- settings/profile.blade.php -- Profil (hanya baca). Perubahan lewat tombol Edit (panel samping). --}}
@php
    $interestTags = collect(explode(',', (string) $user->interests))->map(fn ($tag) => trim($tag))->filter()->take(12);
@endphp

<x-layouts.app title="Pengaturan" heading="Pengaturan">
    <x-settings-tabs active="profile" />

    <div x-data="{ editOpen: {{ $errors->any() ? 'true' : 'false' }} }">
        <x-panel title="Profil">
            <x-slot:actions>
                <x-button type="button" variant="gold" size="sm" x-on:click="editOpen = true">
                    <x-icon name="pen-line" class="h-4 w-4" /> Edit
                </x-button>
            </x-slot:actions>

            <div class="flex items-center gap-4 border-b border-line-soft bg-linear-to-r from-gold-soft/70 to-transparent px-5 py-5">
                @if ($user->photoUrl())
                    <img src="{{ $user->photoUrl() }}" alt="Foto profil {{ $user->name }}" class="h-14 w-14 shrink-0 rounded-full object-cover ring-4 ring-gold/15">
                @else
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-gold text-xl font-bold text-ink ring-4 ring-gold/15" aria-hidden="true">{{ $user->initial() }}</span>
                @endif
                <div class="min-w-0">
                    <p class="truncate text-base font-bold tracking-tight text-ink">{{ $user->name }}</p>
                    <p class="truncate text-sm text-ink/70">{{ $user->email }}</p>
                </div>
            </div>

            <dl class="grid gap-5 p-5 md:grid-cols-2">
                <x-detail-item label="Nama lengkap" :value="$user->name" />
                <x-detail-item label="Email" :value="$user->email" />
                <x-detail-item label="Afiliasi / instansi" :value="$user->affiliation" />
                <x-detail-item label="Negara" :value="$countries[$user->country] ?? null" />
                <x-detail-item label="ORCID iD" :value="$user->orcid" />

                <x-detail-item label="Bidang keahlian / minat riset" class="md:col-span-2">
                    @if ($interestTags->isNotEmpty())
                        <span class="flex flex-wrap gap-1.5">
                            @foreach ($interestTags as $tag)
                                <span class="rounded-full bg-gold-soft px-2.5 py-1 text-xs font-semibold text-gold-dark ring-1 ring-inset ring-gold/25">{{ $tag }}</span>
                            @endforeach
                        </span>
                    @endif
                </x-detail-item>

                <x-detail-item label="Biografi singkat" class="md:col-span-2"><span class="whitespace-pre-line">{{ $user->bio }}</span></x-detail-item>
            </dl>
        </x-panel>

        <x-side-panel model="editOpen" title="Ubah profil" :action="route('settings.profile.update')" method="PUT" submit="Simpan perubahan" width="max-w-xl" enctype="multipart/form-data">
            <div class="space-y-5" x-data="{ interests: @js((string) old('interests', $user->interests)), get tags() { return this.interests.split(',').map(s => s.trim()).filter(Boolean).slice(0, 12); } }">
                <x-file-upload :max-size="5 * 1024 * 1024" name="photo" label="Foto profil" accept=".jpg,.jpeg,.png,.webp"
                               hint="JPG, PNG, atau WEBP, maksimal 5 MB. Hanya tampil untuk Anda; tanpa foto, tampil avatar berinisial."
                               :existing="$user->photoUrl() ? ['name' => 'Foto profil', 'url' => $user->photoUrl(), 'thumb' => $user->photoUrl()] : null" remove-name="remove_photo" />

                <x-input size="compact" name="name" label="Nama lengkap" :value="$user->name" required autocomplete="name" />

                <x-input size="compact" name="email" type="email" label="Email" :value="$user->email" disabled
                         hint="Email dipakai untuk masuk dan belum dapat diubah di sini." />

                <x-input size="compact" name="affiliation" label="Afiliasi / instansi" :value="$user->affiliation" autocomplete="organization" />

                <x-select size="compact" name="country" label="Negara" :options="$countries" :value="$user->country" placeholder="Pilih negara" />

                <x-input size="compact" name="orcid" label="ORCID iD" :value="$user->orcid" placeholder="0000-0002-1825-0097" maxlength="19"
                         hint="Opsional. Format 0000-0000-0000-0000." />

                <div>
                    <x-textarea size="compact" name="interests" label="Bidang keahlian / minat riset" rows="3" :value="$user->interests" x-model="interests"
                                hint="Pisahkan dengan koma. Dipakai editor untuk memilih reviewer." />

                    {{-- Pratinjau: setiap bidang tampil sebagai label --}}
                    <div x-show="tags.length" x-cloak class="mt-2.5 flex flex-wrap gap-1.5" aria-label="Pratinjau bidang keahlian">
                        <template x-for="tag in tags" :key="tag">
                            <span class="rounded-full bg-gold-soft px-2.5 py-1 text-xs font-semibold text-gold-dark ring-1 ring-inset ring-gold/25" x-text="tag"></span>
                        </template>
                    </div>
                </div>

                <x-textarea size="compact" name="bio" label="Biografi singkat" rows="4" :value="$user->bio" />
            </div>
        </x-side-panel>
    </div>
</x-layouts.app>
