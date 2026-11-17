{{-- crossref/edit.blade.php -- Pengaturan Crossref dan prefix DOI jurnal: detail hanya baca, diubah lewat tombol Edit (panel samping). Kata sandi tidak pernah ditampilkan ulang. --}}
@php
    $complete = filled($journal->doi_prefix) && filled($journal->crossref_username) && $hasPassword;
@endphp
<x-layouts.app title="Crossref & DOI" heading="Crossref & DOI">
    <x-slot:actions>
        <x-button type="button" variant="gold" size="sm" x-on:click="$dispatch('open-edit')">
            <x-icon name="pen-line" class="h-4 w-4" /> Edit
        </x-button>
    </x-slot:actions>

    <div x-data="{ editOpen: {{ $errors->any() ? 'true' : 'false' }} }" x-on:open-edit.window="editOpen = true">
        <x-panel title="Pendaftaran DOI ke Crossref" icon="lock" subtitle="Saat artikel terbit, DOI-nya didaftarkan ke Crossref lewat antrean. Tanpa prefix dan kredensial, penerbitan tetap berjalan tanpa DOI.">
            <div class="space-y-5 p-5">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="text-muted">Status:</span>
                    @if ($complete)
                        <x-badge tone="ok">Kredensial lengkap</x-badge>
                    @else
                        <x-badge tone="warn">Belum lengkap, DOI tidak didaftarkan</x-badge>
                    @endif
                    <x-badge :tone="$journal->crossref_mode === 'production' ? 'gold' : 'neutral'">{{ $journal->crossref_mode === 'production' ? 'Mode produksi' : 'Mode uji' }}</x-badge>
                </div>

                <dl class="grid gap-5 sm:grid-cols-2">
                    <x-detail-item label="Prefix DOI" :value="$journal->doi_prefix" />
                    <x-detail-item label="Mode" :value="$journal->crossref_mode === 'production' ? 'Produksi (DOI resmi)' : 'Uji (test.crossref.org, DOI tidak resmi)'" />
                    <x-detail-item label="Username Crossref" :value="$journal->crossref_username" />
                    <x-detail-item label="Kata sandi Crossref">
                        @if ($hasPassword)
                            <span class="tracking-widest" aria-hidden="true">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span>
                            <span class="ml-2 text-xs text-muted">Tersimpan terenkripsi, tidak ditampilkan ulang.</span>
                        @endif
                    </x-detail-item>
                </dl>
            </div>
        </x-panel>

        <x-side-panel model="editOpen" title="Ubah pengaturan Crossref" :action="route('journal.crossref.update', $journal)" method="PUT" submit="Simpan pengaturan" width="max-w-xl">
            <div class="space-y-4" autocomplete="off">
                <x-input size="compact" name="doi_prefix" label="Prefix DOI" placeholder="10.12345" :value="old('doi_prefix', $journal->doi_prefix)" hint="Diberikan Crossref kepada penerbit. Format 10.xxxx." />

                <x-input size="compact" name="crossref_username" label="Username Crossref" autocomplete="off" :value="old('crossref_username', $journal->crossref_username)" />

                <div>
                    <x-input size="compact" type="password" name="crossref_password" label="Kata sandi Crossref" autocomplete="new-password"
                             :placeholder="$hasPassword ? 'Tersimpan, kosongkan bila tidak diubah' : ''"
                             :hint="$hasPassword ? 'Kata sandi tersimpan terenkripsi dan tidak ditampilkan ulang.' : 'Disimpan terenkripsi.'" />
                    @if ($hasPassword)
                        <label class="mt-1.5 flex items-center gap-1.5 text-xs text-ink"><input type="checkbox" name="clear_password" value="1" @checked(old('clear_password')) class="rounded border-control text-gold focus:ring-gold/30"> Hapus kata sandi tersimpan</label>
                    @endif
                </div>

                <x-select size="compact" name="crossref_mode" label="Mode" required :options="['test' => 'Uji (test.crossref.org, DOI tidak resmi)', 'production' => 'Produksi (DOI resmi)']" :value="old('crossref_mode', $journal->crossref_mode)"
                          hint="Gunakan mode uji sampai pendaftaran berhasil dicoba. Mode produksi mewajibkan prefix, username, dan kata sandi." />
            </div>
        </x-side-panel>
    </div>
</x-layouts.app>
