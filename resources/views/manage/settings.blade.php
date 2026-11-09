{{-- manage/settings.blade.php --}}
@php
    $hasOld       = session()->hasOldInput();
    $selfRegister = $hasOld ? (bool) old('allow_author_self_register') : (bool) $journal->allow_author_self_register;
    $accepting    = $hasOld ? (bool) old('accepting_submissions') : (bool) $journal->accepting_submissions;
@endphp

<x-layouts.app title="Atur Jurnal" heading="Atur Jurnal">
    @if (! $journal->isActive())
        <x-alert type="warning" title="Jurnal ini belum aktif" class="mb-6">
            Jurnal belum tampil di situs publik. Selesaikan pengaturannya, lalu minta Admin Sistem mengaktifkannya.
        </x-alert>
    @endif

    <x-content-tabs :journal="$journal" active="settings" />

    <form method="POST" action="{{ route('journal.manage.settings.update', $journal) }}" class="space-y-6"
          x-data="{ dirty: false }" @input="dirty = true" @change="dirty = true">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <x-alert type="error" title="Ada isian yang perlu diperbaiki">
                <ul class="mt-1 list-disc space-y-0.5 pl-5">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <x-panel title="Identitas jurnal" subtitle="Nama, nomor ISSN, akreditasi, dan penerbit.">
            <div class="grid gap-5 p-5 sm:grid-cols-2">
                {{-- Info yang hanya bisa diubah Admin Sistem --}}
                <div class="flex flex-wrap items-center gap-x-8 gap-y-3 rounded-lg border border-line-strong bg-sand/70 px-4 py-3 sm:col-span-2">
                    <div x-data="{
                            copied: false,
                            copy() {
                                navigator.clipboard?.writeText(window.location.origin + @js('/j/'.$journal->slug)).then(() => {
                                    this.copied = true;
                                    setTimeout(() => this.copied = false, 1800);
                                });
                            }
                        }">
                        <p class="text-xs font-semibold text-ink/70">Alamat jurnal</p>
                        <div class="mt-1 flex items-center gap-2">
                            <span class="text-sm font-bold text-ink">/j/{{ $journal->slug }}</span>
                            <button type="button" x-on:click="copy()"
                                    class="inline-flex items-center gap-1 rounded-md border border-line-strong bg-white px-2 py-1 text-xs font-semibold text-ink shadow-xs transition hover:border-navy/25 hover:bg-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50"
                                    x-bind:aria-label="copied ? 'Alamat tersalin' : 'Salin alamat jurnal'">
                                <svg x-show="! copied" class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                                <svg x-show="copied" x-cloak class="h-3.5 w-3.5 text-ok" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                            </button>
                            @if ($journal->isActive())
                                <a href="{{ route('journal.home', ['journal' => $journal]) }}" target="_blank" rel="noopener"
                                   class="inline-flex items-center gap-1 rounded-md px-1 py-1 text-xs font-semibold text-gold-dark transition hover:text-gold focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50">
                                    Buka halaman publik
                                    <x-icon name="external-link" class="h-3.5 w-3.5" />
                                </a>
                            @endif
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-semibold text-ink/70">Status</p>
                        <div class="mt-1"><x-journal-status-badge :status="$journal->status" /></div>
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <x-input size="compact" name="name" label="Nama jurnal" :value="$journal->name" required />
                </div>
                <x-input size="compact" name="abbreviation" label="Singkatan" :value="$journal->abbreviation" />
                <x-input size="compact" name="publisher" label="Penerbit" :value="$journal->publisher" />
                <x-input size="compact" name="issn" label="p-ISSN (cetak)" :value="$journal->issn" />
                <x-input size="compact" name="eissn" label="e-ISSN (online)" :value="$journal->eissn" />
                <x-select size="compact" name="accreditation" label="Akreditasi" :value="$journal->accreditation" placeholder="Belum terakreditasi"
                          :options="['SINTA 1' => 'SINTA 1', 'SINTA 2' => 'SINTA 2', 'SINTA 3' => 'SINTA 3', 'SINTA 4' => 'SINTA 4', 'SINTA 5' => 'SINTA 5', 'SINTA 6' => 'SINTA 6']" />
            </div>
        </x-panel>

        <x-panel title="Konten dan kontak" subtitle="Ditampilkan pada halaman publik jurnal.">
            <div class="space-y-5 p-5">
                <x-textarea size="compact" name="description" label="Deskripsi jurnal" rows="4" :value="$journal->description" />
                <x-textarea size="compact" name="focus_scope" label="Fokus dan ruang lingkup" rows="4" :value="$journal->focus_scope"
                            hint="Satu topik per baris. Ditampilkan pada halaman jurnal." />
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-input size="compact" name="contact_email" type="email" label="Email kontak" :value="$journal->contact_email" required />
                    <x-input size="compact" name="website" type="url" label="Situs web" :value="$journal->website" placeholder="https://" />
                    <x-input size="compact" name="doi_prefix" label="Prefix DOI" :value="$journal->doi_prefix" placeholder="10.12345" />
                </div>
            </div>
        </x-panel>

        <x-panel title="Kebijakan" subtitle="Akses, peer review, dan pendaftaran Author.">
            <div class="grid gap-5 p-5 sm:grid-cols-2">
                <x-select size="compact" name="access_policy" label="Kebijakan akses" :value="$journal->access_policy"
                          :options="['open_access' => 'Open access', 'delayed_open_access' => 'Delayed open access', 'subscription' => 'Berlangganan']" />
                <x-select size="compact" name="review_type" label="Jenis peer review" :value="$journal->review_type"
                          :options="['double_blind' => 'Double blind', 'single_blind' => 'Single blind', 'open' => 'Open review']" />

                <div class="sm:col-span-2">
                    <x-checkbox name="accepting_submissions" value="1" :checked="$accepting"
                                label="Jurnal sedang menerima naskah"
                                description="Bila dimatikan, Author tidak dapat memulai atau mengirim naskah baru ke jurnal ini. Naskah yang sudah berjalan tidak terpengaruh." />
                </div>

                <div class="sm:col-span-2">
                    <x-checkbox name="allow_author_self_register" value="1" :checked="$selfRegister"
                                label="Izinkan pengguna mendaftar sebagai Author sendiri"
                                description="Bila dimatikan, pendaftaran Author menunggu persetujuan Anda di menu Pengguna & Peran." />
                </div>
            </div>
        </x-panel>

        {{-- Bilah simpan menempel di bawah layar --}}
        <div class="sticky bottom-4 z-20 flex flex-wrap items-center gap-3 rounded-xl border border-line-strong bg-white/90 px-4 py-3 shadow-pop backdrop-blur-md">
            <p class="flex items-center gap-2 text-sm font-medium text-ink" aria-live="polite">
                <span x-show="dirty" x-cloak class="flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-gold" aria-hidden="true"></span>
                    Ada perubahan yang belum disimpan
                </span>
            </p>

            <div class="ml-auto">
                <x-button type="submit" variant="gold">Simpan pengaturan</x-button>
            </div>
        </div>
    </form>
</x-layouts.app>
