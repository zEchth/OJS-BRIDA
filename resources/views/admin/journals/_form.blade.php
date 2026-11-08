{{-- admin/journals/_form.blade.php --}}
@php
    $hasOld        = session()->hasOldInput();
    $selfRegister  = $hasOld ? (bool) old('allow_author_self_register') : (bool) $journal->allow_author_self_register;
    $featured      = $hasOld ? (bool) old('is_featured') : (bool) $journal->is_featured;
    $currentStatus = (string) old('status', $journal->status ?? 'pending_config');

    $statusOptions = [
        'pending_config' => ['label' => 'Pending config', 'tone' => 'warn', 'desc' => 'Belum tampil di situs publik.'],
        'active'         => ['label' => 'Aktif',          'tone' => 'ok',   'desc' => 'Tampil di situs publik.'],
        'archived'       => ['label' => 'Archived',       'tone' => 'bad',  'desc' => 'Tidak tampil di situs publik.'],
    ];
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6"
      x-data="{ dirty: false }" @input="dirty = true" @change="dirty = true">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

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
            <div class="sm:col-span-2">
                <x-input size="compact" name="name" label="Nama jurnal" :value="$journal->name" required />
            </div>
            <x-input size="compact" name="abbreviation" label="Singkatan" :value="$journal->abbreviation" />
            <x-input size="compact" name="slug" label="Alamat jurnal (slug)" :value="$journal->slug"
                     hint="Dipakai pada URL: /j/alamat-jurnal. Kosongkan untuk dibuat otomatis dari nama." />
            <x-input size="compact" name="issn" label="p-ISSN (cetak)" :value="$journal->issn" />
            <x-input size="compact" name="eissn" label="e-ISSN (online)" :value="$journal->eissn" />
            <x-select size="compact" name="accreditation" label="Akreditasi" :value="$journal->accreditation" placeholder="Belum terakreditasi"
                      :options="['SINTA 1' => 'SINTA 1', 'SINTA 2' => 'SINTA 2', 'SINTA 3' => 'SINTA 3', 'SINTA 4' => 'SINTA 4', 'SINTA 5' => 'SINTA 5', 'SINTA 6' => 'SINTA 6']" />
            <x-input size="compact" name="publisher" label="Penerbit" :value="$journal->publisher" />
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
                <x-checkbox name="allow_author_self_register" value="1" :checked="$selfRegister"
                            label="Izinkan pengguna mendaftar sebagai Author sendiri"
                            description="Bila dimatikan, pendaftaran Author menunggu persetujuan Admin Jurnal." />
            </div>
        </div>
    </x-panel>

    <x-panel title="Status dan tampilan" subtitle="Menentukan apakah jurnal tampil di situs publik.">
        <div class="space-y-5 p-5">
            <fieldset>
                <legend class="text-sm font-semibold text-ink">Status jurnal</legend>
                <p class="mb-3 mt-0.5 text-xs text-muted">Hanya jurnal berstatus Aktif yang tampil di situs publik.</p>

                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach ($statusOptions as $value => $opt)
                        <label class="group relative cursor-pointer">
                            <input type="radio" name="status" value="{{ $value }}" class="peer sr-only" @checked($currentStatus === (string) $value)>
                            <span class="flex h-full flex-col gap-2 rounded-lg border border-line-strong bg-white p-4 shadow-xs transition duration-200 hover:border-gold/50 peer-checked:border-gold peer-checked:bg-gold-soft peer-checked:ring-2 peer-checked:ring-gold/30 peer-focus-visible:ring-2 peer-focus-visible:ring-gold/60 peer-focus-visible:ring-offset-2">
                                <span class="flex items-center justify-between gap-2">
                                    <x-badge :tone="$opt['tone']" :dot="true">{{ $opt['label'] }}</x-badge>
                                    <svg class="h-5 w-5 text-gold opacity-0 transition duration-200 group-has-[:checked]:opacity-100" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.801 10A10 10 0 1 1 17 3.335"/><path d="m9 11 3 3L22 4"/></svg>
                                </span>
                                <span class="text-xs text-ink/70">{{ $opt['desc'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                @error('status')
                    <p class="mt-2 text-xs font-medium text-bad">{{ $message }}</p>
                @enderror
            </fieldset>

            <x-checkbox name="is_featured" value="1" :checked="$featured"
                        label="Tampilkan sebagai Jurnal Unggulan"
                        description="Maksimal 3 jurnal ditampilkan di beranda." />
        </div>
    </x-panel>

    {{-- Bilah simpan menempel di bawah layar supaya selalu terjangkau pada form panjang --}}
    <div class="sticky bottom-4 z-20 flex flex-wrap items-center gap-3 rounded-xl border border-line-strong bg-white/90 px-4 py-3 shadow-pop backdrop-blur-md">
        <p class="flex items-center gap-2 text-sm font-medium text-ink" aria-live="polite">
            <span x-show="dirty" x-cloak class="flex items-center gap-2">
                <span class="h-2 w-2 rounded-full bg-gold" aria-hidden="true"></span>
                Ada perubahan yang belum disimpan
            </span>
        </p>

        <div class="ml-auto flex gap-3">
            <x-button variant="outline" :href="route('admin.journals.index')">Batal</x-button>
            <x-button type="submit" variant="gold">{{ $submitLabel }}</x-button>
        </div>
    </div>
</form>
