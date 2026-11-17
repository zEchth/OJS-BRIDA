{{-- settings/password.blade.php -- Kata sandi. Perubahan lewat tombol Ubah password (panel samping). --}}

<x-layouts.app title="Pengaturan" heading="Pengaturan">
    <x-settings-tabs active="password" />

    <div x-data="{ editOpen: {{ $errors->any() ? 'true' : 'false' }} }">
        <x-panel title="Kata sandi" subtitle="Gunakan password yang panjang dan tidak dipakai di layanan lain.">
            <x-slot:actions>
                <x-button type="button" variant="gold" size="sm" x-on:click="editOpen = true">
                    <x-icon name="pen-line" class="h-4 w-4" /> Ubah password
                </x-button>
            </x-slot:actions>

            <dl class="p-5">
                <x-detail-item label="Password">
                    <span class="tracking-widest" aria-label="Disembunyikan">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span>
                </x-detail-item>
            </dl>
        </x-panel>

        <x-side-panel model="editOpen" title="Ubah password" :action="route('settings.password.update')" method="PUT" submit="Simpan password" width="max-w-xl">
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
                <p class="mt-1 text-xs text-ink/70">Kekuatan hanya saran; syarat wajibnya adalah panjang minimal.</p>

                {{-- Kekuatan password (saran, bukan syarat) --}}
                <div class="mt-4" aria-live="polite">
                    <div class="flex gap-1.5">
                        <template x-for="i in 4" :key="i">
                            <span class="h-1.5 flex-1 rounded-full bg-line transition-colors duration-300" :class="pw.length && i <= score ? barColor : 'bg-line'"></span>
                        </template>
                    </div>
                    <p class="mt-1.5 text-xs text-ink/70">Kekuatan: <span class="font-semibold text-ink" x-text="pw.length ? label : '-'"></span></p>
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
