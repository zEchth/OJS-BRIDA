{{-- settings/profile.blade.php -- Profil (hanya baca): kartu berkepala foto, nama, dan email dengan tombol Edit (satu-satunya
     tombol emas), lalu data lainnya berupa baris bergaris pemisah (mulai lg Negara dan ORCID berdua, data panjang selebar kartu); di bawahnya satu baris Password.
     Perubahan lewat panel samping. --}}
<x-layouts.app title="Pengaturan" heading="Pengaturan">
    <x-settings-tabs active="profile" />

    @error('email_change')
        <x-alert type="error" class="mb-4">{{ $message }}</x-alert>
    @enderror

    @if ($user->pending_email)
        <x-alert type="warning" title="Email baru menunggu konfirmasi" class="mb-4">
            <p>Buka link yang kami kirim ke <strong>{{ $user->pending_email }}</strong> (berlaku {{ \App\Mail\EmailChangeConfirmationMail::EXPIRES_IN_MINUTES }} menit). Sampai dikonfirmasi, Anda tetap masuk dengan {{ $user->email }}.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('settings.email.resend') }}">
                    @csrf
                    <x-button type="submit" variant="outline" size="sm">Kirim ulang link</x-button>
                </form>
                <form method="POST" action="{{ route('settings.email.cancel') }}">
                    @csrf
                    @method('DELETE')
                    <x-button type="submit" variant="outline" size="sm">Batalkan penggantian</x-button>
                </form>
            </div>
        </x-alert>
    @endif

    <div x-data="{ editOpen: {{ $errors->any() && ! $errors->hasAny(['current_password', 'password', 'password_confirmation', 'email_change']) ? 'true' : 'false' }}, passwordOpen: {{ $errors->hasAny(['current_password', 'password', 'password_confirmation']) ? 'true' : 'false' }} }">
        <x-panel>
            <div class="flex flex-wrap items-center gap-4 border-b border-line bg-linear-to-r from-gold-soft/70 to-transparent px-5 py-5">
                @if ($user->photoUrl())
                    <img src="{{ $user->photoUrl() }}" alt="Foto profil {{ $user->name }}" class="h-14 w-14 shrink-0 rounded-full object-cover ring-4 ring-gold/15">
                @else
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-gold text-xl font-bold text-ink ring-4 ring-gold/15" aria-hidden="true">{{ $user->initial() }}</span>
                @endif
                <div class="min-w-0 flex-1 basis-40">
                    <h2 class="truncate text-base font-bold tracking-tight text-ink">{{ $user->name }}</h2>
                    <p class="truncate text-sm text-ink-soft">{{ $user->email }}</p>
                </div>
                <x-button type="button" variant="gold" size="sm" class="ml-auto" x-on:click="editOpen = true">
                    <x-icon name="pen-line" class="h-4 w-4" /> Edit
                </x-button>
            </div>

            {{-- Garis di setiap baris. Mulai lg hanya data pendek (Negara, ORCID) yang berdampingan, dipisah garis tegak --}}
            <dl class="grid lg:grid-cols-2">
                <x-detail-item row label="Afiliasi / instansi" :value="$user->affiliation" class="border-b border-line lg:col-span-2" />
                <x-detail-item row label="Negara" :value="$countries[$user->country] ?? null" class="border-b border-line lg:border-r" />
                <x-detail-item row label="ORCID iD" :value="$user->orcid" class="border-b border-line" />

                <x-detail-item row label="Bidang keahlian" class="border-b border-line lg:col-span-2">
                    @if ($user->interestTags() !== [])
                        <span class="flex flex-wrap gap-1.5">
                            @foreach ($user->interestTags() as $tag)
                                <x-interest-tag>{{ $tag }}</x-interest-tag>
                            @endforeach
                        </span>
                    @endif
                </x-detail-item>

                {{-- Slot dibiarkan kosong bila belum ada biografi, agar tampil "Belum diisi" --}}
                <x-detail-item row label="Biografi singkat" class="lg:col-span-2">
                    @if (filled($user->bio))<span class="whitespace-pre-line">{{ $user->bio }}</span>@endif
                </x-detail-item>
            </dl>
        </x-panel>

        <x-panel class="mt-stack">
            <div class="flex flex-wrap items-center justify-between gap-x-3 pr-panel">
                <dl class="min-w-0">
                    <x-detail-item row label="Password">
                        <span class="tracking-widest" aria-label="Disembunyikan">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span>
                    </x-detail-item>
                </dl>
                <x-button type="button" variant="outline" size="sm" class="my-3 ml-auto" x-on:click="passwordOpen = true">
                    <x-icon name="pen-line" class="h-4 w-4" /> Ubah password
                </x-button>
            </div>
        </x-panel>

        <x-side-panel model="editOpen" title="Ubah profil" :action="route('settings.profile.update')" method="PUT" submit="Simpan perubahan" width="max-w-xl" enctype="multipart/form-data">
            <div class="space-y-5" x-data="{ email: @js((string) old('email', $user->email)), get emailChanged() { return this.email.trim().toLowerCase() !== @js(mb_strtolower($user->email)); }, interests: @js((string) old('interests', $user->interests)), get tags() { return this.interests.split(',').map(s => s.trim()).filter(Boolean).slice(0, 12); } }">
                <x-file-upload :max-size="5 * 1024 * 1024" name="photo" label="Foto profil" accept=".jpg,.jpeg,.png,.webp"
                               hint="JPG, PNG, atau WEBP, maksimal 5 MB. Hanya tampil untuk Anda; tanpa foto, tampil avatar berinisial."
                               :existing="$user->photoUrl() ? ['name' => 'Foto profil', 'url' => $user->photoUrl(), 'thumb' => $user->photoUrl()] : null" remove-name="remove_photo" />

                <x-input size="compact" name="name" label="Nama lengkap" :value="$user->name" required autocomplete="name" />

                <x-input size="compact" name="email" type="email" label="Email" :value="$user->email" required autocomplete="email"
                         hint="Dipakai untuk masuk dan menerima notifikasi." x-model="email" />

                <div x-show="emailChanged" x-cloak>
                    <x-input size="compact" name="email_password" type="password" label="Password saat ini" autocomplete="current-password"
                             x-bind:required="emailChanged" hint="Diperlukan untuk mengonfirmasi penggantian email. Email baru berlaku setelah Anda membuka link yang kami kirim ke alamat baru." />
                </div>

                <x-input size="compact" name="affiliation" label="Afiliasi / instansi" :value="$user->affiliation" autocomplete="organization" />

                <x-select size="compact" name="country" label="Negara" :options="$countries" :value="$user->country" placeholder="Pilih negara" />

                <x-input size="compact" name="orcid" label="ORCID iD" :value="$user->orcid" placeholder="0000-0002-1825-0097" maxlength="19"
                         hint="Opsional. Format 0000-0000-0000-0000." />

                <div>
                    <x-textarea size="compact" name="interests" label="Bidang keahlian / minat riset" rows="3" :value="$user->interests" x-model="interests"
                                hint="Pisahkan dengan koma. Ditampilkan kepada Section Editor saat memilih reviewer." />

                    {{-- Pratinjau: setiap bidang tampil sebagai label --}}
                    <div x-show="tags.length" x-cloak class="mt-2.5 flex flex-wrap gap-1.5" aria-label="Pratinjau bidang keahlian">
                        <template x-for="tag in tags" :key="tag">
                            <x-interest-tag x-text="tag" />
                        </template>
                    </div>
                </div>

                <x-textarea size="compact" name="bio" label="Biografi singkat" rows="4" :value="$user->bio" />
            </div>
        </x-side-panel>

        <x-side-panel model="passwordOpen" title="Ubah password" :action="route('settings.password.update')" method="PUT" submit="Simpan password" width="max-w-md">
            <div x-data="{
              current: '',
              pw: '',
              confirm: '',
              get lengthOk() { return this.pw.length >= 8; },
              get differs() { return this.pw.length > 0 && this.current.length > 0 && this.pw !== this.current; },
              get matches() { return this.confirm.length > 0 && this.pw === this.confirm; },
              get score() {
                  const p = this.pw;
                  if (! p) return 0;
                  let s = 0;
                  if (p.length >= 8) s++;
                  if (p.length >= 12) s++;
                  if (/[a-z]/.test(p) && /[A-Z]/.test(p)) s++;
                  if (/\d/.test(p) && /[^A-Za-z0-9]/.test(p)) s++;
                  return s;
              },
              get label() { return ['Terlalu pendek', 'Lemah', 'Cukup', 'Kuat', 'Sangat kuat'][this.score]; },
              get barColor() { return ['bg-line', 'bg-bad', 'bg-warn', 'bg-ok', 'bg-ok'][this.score]; }
          }">
        <div class="space-y-6">
            <div class="space-y-5">
                <x-input size="compact" name="current_password" type="password" label="Password saat ini" required autocomplete="current-password" x-model="current" />

                <x-input size="compact" name="password" type="password" label="Password baru" required autocomplete="new-password" x-model="pw" />

                <div>
                    <x-input size="compact" name="password_confirmation" type="password" label="Konfirmasi password baru" required autocomplete="new-password" x-model="confirm" />
                    <p x-show="confirm.length" x-cloak class="mt-1.5 text-xs font-medium" :class="matches ? 'text-ok' : 'text-bad'"
                       x-text="matches ? 'Password cocok.' : 'Password belum cocok.'" aria-live="polite"></p>
                </div>
            </div>

            <aside class="h-fit rounded-lg border border-line-strong bg-sand/60 p-5" aria-label="Kekuatan dan syarat password">
                <h3 class="text-sm font-bold text-ink">Kekuatan dan syarat</h3>

                {{-- Kekuatan password (saran, bukan syarat) --}}
                <div class="mt-4" aria-live="polite">
                    <div class="flex gap-1.5">
                        <template x-for="i in 4" :key="i">
                            <span class="h-1.5 flex-1 rounded-full bg-line transition-colors duration-300" :class="pw.length && i <= score ? barColor : 'bg-line'"></span>
                        </template>
                    </div>
                    <p class="mt-1.5 text-xs text-ink-soft">Kekuatan: <span class="font-semibold text-ink" x-text="pw.length ? label : '-'"></span></p>
                </div>

                <ul class="mt-4 space-y-1.5 text-xs">
                    <li class="flex items-center gap-2 transition-colors" :class="lengthOk ? 'text-ok' : 'text-muted'">
                        <svg x-show="lengthOk" x-cloak class="h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.801 10A10 10 0 1 1 17 3.335"/><path d="m9 11 3 3L22 4"/></svg>
                        <svg x-show="! lengthOk" class="h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/></svg>
                        Minimal 8 karakter
                    </li>
                    <li class="flex items-center gap-2 transition-colors" :class="differs ? 'text-ok' : 'text-muted'">
                        <svg x-show="differs" x-cloak class="h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.801 10A10 10 0 1 1 17 3.335"/><path d="m9 11 3 3L22 4"/></svg>
                        <svg x-show="! differs" class="h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/></svg>
                        Berbeda dari password saat ini
                    </li>
                </ul>
            </aside>
        </div>
            </div>
        </x-side-panel>
    </div>
</x-layouts.app>
