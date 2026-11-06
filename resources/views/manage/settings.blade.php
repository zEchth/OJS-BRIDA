@php
    $hasOld       = session()->hasOldInput();
    $selfRegister = $hasOld ? (bool) old('allow_author_self_register') : (bool) $journal->allow_author_self_register;
@endphp

<x-layouts.app title="Pengaturan Jurnal" heading="Pengaturan Jurnal">
    @if (! $journal->isActive())
        <x-alert type="warning" class="mb-6">
            Jurnal ini belum aktif sehingga belum tampil di situs publik. Selesaikan pengaturannya, lalu minta Admin Sistem mengaktifkannya.
        </x-alert>
    @endif

    <form method="POST" action="{{ route('journal.manage.settings.update', $journal) }}" class="max-w-4xl space-y-6">
        @csrf
        @method('PUT')

        <x-panel title="Identitas jurnal">
            <div class="grid gap-5 p-5 sm:grid-cols-2">
                <div class="sm:col-span-2 flex flex-wrap items-center gap-x-6 gap-y-2 rounded-md bg-sand px-4 py-3 text-xs text-ink/80">
                    <span>Alamat: <strong>/j/{{ $journal->slug }}</strong></span>
                    <span class="flex items-center gap-2">Status: <x-journal-status-badge :status="$journal->status" /></span>
                    <span class="text-muted">Alamat, status, dan jurnal unggulan diatur oleh Admin Sistem.</span>
                </div>

                <div class="sm:col-span-2">
                    <x-input name="name" label="Nama jurnal" :value="$journal->name" required />
                </div>
                <x-input name="abbreviation" label="Singkatan" :value="$journal->abbreviation" />
                <x-input name="publisher" label="Penerbit" :value="$journal->publisher" />
                <x-input name="issn" label="p-ISSN (cetak)" :value="$journal->issn" />
                <x-input name="eissn" label="e-ISSN (online)" :value="$journal->eissn" />
                <x-select name="accreditation" label="Akreditasi" :value="$journal->accreditation" placeholder="Belum terakreditasi"
                          :options="['SINTA 1' => 'SINTA 1', 'SINTA 2' => 'SINTA 2', 'SINTA 3' => 'SINTA 3', 'SINTA 4' => 'SINTA 4', 'SINTA 5' => 'SINTA 5', 'SINTA 6' => 'SINTA 6']" />
            </div>
        </x-panel>

        <x-panel title="Konten dan kontak">
            <div class="space-y-5 p-5">
                <x-textarea name="description" label="Deskripsi jurnal" rows="4" :value="$journal->description" />
                <x-textarea name="focus_scope" label="Fokus dan ruang lingkup" rows="4" :value="$journal->focus_scope"
                            hint="Satu topik per baris. Ditampilkan pada halaman jurnal." />
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-input name="contact_email" type="email" label="Email kontak" :value="$journal->contact_email" required />
                    <x-input name="website" type="url" label="Situs web" :value="$journal->website" placeholder="https://" />
                    <x-input name="doi_prefix" label="Prefix DOI" :value="$journal->doi_prefix" placeholder="10.12345" />
                </div>
            </div>
        </x-panel>

        <x-panel title="Kebijakan">
            <div class="grid gap-5 p-5 sm:grid-cols-2">
                <x-select name="access_policy" label="Kebijakan akses" :value="$journal->access_policy"
                          :options="['open_access' => 'Open access', 'delayed_open_access' => 'Delayed open access', 'subscription' => 'Berlangganan']" />
                <x-select name="review_type" label="Jenis peer review" :value="$journal->review_type"
                          :options="['double_blind' => 'Double blind', 'single_blind' => 'Single blind', 'open' => 'Open review']" />

                <div class="sm:col-span-2">
                    <label class="flex items-start gap-3 text-sm text-ink">
                        <input type="checkbox" name="allow_author_self_register" value="1" @checked($selfRegister)
                               class="mt-0.5 h-4 w-4 rounded border-line accent-gold">
                        <span>
                            <span class="font-semibold">Izinkan pengguna mendaftar sebagai Author sendiri</span>
                            <span class="block text-xs text-muted">Bila dimatikan, pendaftaran Author menunggu persetujuan Anda di menu Pengguna & Peran.</span>
                        </span>
                    </label>
                </div>
            </div>
        </x-panel>

        <div class="flex justify-end">
            <x-button type="submit" variant="gold">Simpan pengaturan</x-button>
        </div>
    </form>
</x-layouts.app>