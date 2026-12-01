{{-- manage/settings.blade.php -- Profil Jurnal, tab Umum: detail hanya baca dalam satu kartu "Pengaturan umum" yang dibagi per
     bagian dengan garis; perubahan lewat tombol Edit di kepala kartu (panel samping). --}}
@php
    $hasOld       = session()->hasOldInput();
    $selfRegister = $hasOld ? (bool) old('allow_author_self_register') : (bool) $journal->allow_author_self_register;
    $accepting    = $hasOld ? (bool) old('accepting_submissions') : (bool) $journal->accepting_submissions;
    $latest       = $journal->latestAccreditation;
    $accStatus    = $latest?->status();
    $statusLabels = ['valid' => 'Berlaku', 'expiring' => 'Segera berakhir', 'expired' => 'Berakhir', 'incomplete' => 'Perlu dilengkapi'];
    $statusTones  = ['valid' => 'ok', 'expiring' => 'warn', 'expired' => 'bad', 'incomplete' => 'warn'];
    $date         = fn ($value) => $value?->translatedFormat('j F Y');
    $heading      = 'px-panel pt-4 text-sm font-bold text-ink';
@endphp

<x-layouts.app title="Profil Jurnal" heading="Profil Jurnal">
    <x-accreditation-alert :journal="$journal" class="mb-6" />

    @if (! $journal->isActive())
        <x-alert type="warning" title="Jurnal ini belum aktif" class="mb-6">
            Jurnal belum tampil di situs publik. Selesaikan pengaturannya, lalu minta Admin Sistem mengaktifkannya.
        </x-alert>
    @endif

    <x-content-tabs :journal="$journal" active="settings" />

    <div x-data="{ editOpen: {{ $errors->any() ? 'true' : 'false' }} }">
        <x-panel title="Pengaturan umum">
            <x-slot:actions>
                <x-button type="button" variant="gold" size="sm" x-on:click="editOpen = true">
                    <x-icon name="pen-line" class="h-4 w-4" /> Edit
                </x-button>
            </x-slot:actions>

            <div class="divide-y divide-line-strong">
                <section aria-labelledby="umum-identitas">
                    <h3 id="umum-identitas" class="{{ $heading }}">Identitas jurnal</h3>
                    <dl class="grid gap-5 px-panel pb-panel pt-3 sm:grid-cols-2">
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
                                <p class="text-xs font-semibold text-ink-soft">Alamat jurnal</p>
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
                                <p class="text-xs font-semibold text-ink-soft">Status</p>
                                <div class="mt-1"><x-journal-status-badge :status="$journal->status" /></div>
                            </div>
                        </div>
                        <x-detail-item label="Nama jurnal" :value="$journal->name" class="sm:col-span-2" />
                        <x-detail-item label="Singkatan" :value="$journal->abbreviation" />
                        <x-detail-item label="Penerbit" :value="$journal->publisher" />
                        <x-detail-item label="p-ISSN (cetak)" :value="$journal->issn" />
                        <x-detail-item label="e-ISSN (online)" :value="$journal->eissn" />
                    </dl>
                </section>

                <section id="akreditasi" aria-labelledby="umum-akreditasi" class="scroll-mt-24">
                    <h3 id="umum-akreditasi" class="{{ $heading }}">Akreditasi SINTA</h3>
                    @if ($latest)
                        <dl class="grid gap-5 px-panel pb-panel pt-3 sm:grid-cols-2">
                            <x-detail-item label="Peringkat">
                                {{ $latest->label }}
                                @if ($accStatus) <x-badge class="ml-2" :tone="$statusTones[$accStatus] ?? 'neutral'">{{ $statusLabels[$accStatus] ?? $accStatus }}</x-badge> @endif
                            </x-detail-item>
                            <x-detail-item label="Nomor SK" :value="$latest->sk_number" />
                            <x-detail-item label="Berlaku mulai" :value="$date($latest->valid_from)" />
                            <x-detail-item label="Berlaku sampai" :value="$date($latest->valid_until)" />
                            <x-detail-item label="Tautan profil SINTA" class="sm:col-span-2">
                                @if ($latest->sinta_url)
                                    <a href="{{ $latest->sinta_url }}" target="_blank" rel="noopener" class="font-semibold text-gold-dark underline-offset-4 hover:underline">{{ $latest->sinta_url }}</a>
                                @endif
                            </x-detail-item>
                        </dl>
                    @else
                        <p class="px-panel pb-panel pt-3 text-sm text-muted">Jurnal belum terakreditasi.</p>
                    @endif
                </section>

                <section aria-labelledby="umum-konten">
                    <h3 id="umum-konten" class="{{ $heading }}">Konten dan kontak</h3>
                    <dl class="space-y-5 px-panel pb-panel pt-3">
                        <x-detail-item label="Deskripsi jurnal"><span class="whitespace-pre-line">{{ $journal->description }}</span></x-detail-item>
                        <x-detail-item label="Fokus dan ruang lingkup"><span class="whitespace-pre-line">{{ $journal->focus_scope }}</span></x-detail-item>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-detail-item label="Email kontak" :value="$journal->contact_email" />
                        </div>
                    </dl>
                </section>

                <section aria-labelledby="umum-kebijakan">
                    <h3 id="umum-kebijakan" class="{{ $heading }}">Kebijakan</h3>
                    <div class="grid gap-5 px-panel pb-panel pt-3 sm:grid-cols-2">
                        <x-journal-policy-info :show-description="false" />
                        <x-detail-item label="Penerimaan naskah">
                            <x-badge :tone="$journal->accepting_submissions ? 'ok' : 'bad'">{{ $journal->accepting_submissions ? 'Sedang menerima naskah' : 'Tidak menerima naskah' }}</x-badge>
                        </x-detail-item>
                        <x-detail-item label="Pendaftaran Author">
                            {{ $journal->allow_author_self_register ? 'Pengguna dapat mendaftar sendiri' : 'Menunggu persetujuan Admin Jurnal' }}
                        </x-detail-item>
                        <x-journal-license-info :journal="$journal" />
                    </div>
                </section>
            </div>
        </x-panel>

        <x-side-panel model="editOpen" title="Ubah pengaturan jurnal" :action="route('journal.manage.settings.update', $journal)" method="PUT" submit="Simpan pengaturan">
            @if ($errors->any())
                <x-alert type="error" title="Ada isian yang perlu diperbaiki">
                    <ul class="mt-1 list-disc space-y-0.5 pl-5">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

    <x-panel title="Identitas jurnal">
        <div class="grid gap-5 p-panel sm:grid-cols-2">
            <div class="sm:col-span-2">
                <x-input size="compact" name="name" label="Nama jurnal" :value="$journal->name" required />
            </div>
            <x-input size="compact" name="abbreviation" label="Singkatan" :value="$journal->abbreviation" />
            <x-input size="compact" name="publisher" label="Penerbit" :value="$journal->publisher" />
            <x-input size="compact" name="issn" label="p-ISSN (cetak)" :value="$journal->issn" />
            <x-input size="compact" name="eissn" label="e-ISSN (online)" :value="$journal->eissn" />
            <x-accreditation-fields :journal="$journal" :anchor="false" />
        </div>
    </x-panel>

    <x-panel title="Konten dan kontak">
        <div class="space-y-5 p-panel">
            <x-textarea size="compact" name="description" label="Deskripsi jurnal" rows="4" :value="$journal->description" />
            <x-textarea size="compact" name="focus_scope" label="Fokus dan ruang lingkup" rows="4" :value="$journal->focus_scope"
                        hint="Satu topik per baris. Ditampilkan pada halaman jurnal." />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input size="compact" name="contact_email" type="email" label="Email kontak" :value="$journal->contact_email" required />
            </div>
        </div>
    </x-panel>

    <x-panel title="Kebijakan">
        <div class="grid gap-5 p-panel sm:grid-cols-2">
            <x-journal-policy-info :show-description="false" />

            <x-journal-license-fields :journal="$journal" />

            <div class="sm:col-span-2">
                <x-checkbox name="accepting_submissions" value="1" :checked="$accepting"
                            label="Jurnal sedang menerima naskah" />
            </div>

            <div class="sm:col-span-2">
                <x-checkbox name="allow_author_self_register" value="1" :checked="$selfRegister"
                            label="Izinkan pengguna mendaftar sebagai Author sendiri" />
            </div>
        </div>
    </x-panel>
        </x-side-panel>
    </div>
</x-layouts.app>
