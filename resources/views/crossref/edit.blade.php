{{-- crossref/edit.blade.php -- Pengaturan Crossref dan prefix DOI jurnal. Kata sandi tidak pernah ditampilkan ulang. --}}
@php
    $complete = filled($journal->doi_prefix) && filled($journal->crossref_username) && $hasPassword;
@endphp
<x-layouts.app title="Crossref & DOI" heading="Crossref & DOI">
    <x-panel title="Pendaftaran DOI ke Crossref" icon="lock" subtitle="Saat artikel terbit, DOI-nya didaftarkan ke Crossref lewat antrean. Tanpa prefix dan kredensial, penerbitan tetap berjalan tanpa DOI.">
        <form method="POST" action="{{ route('journal.crossref.update', $journal) }}" class="space-y-4 p-5" autocomplete="off">
            @csrf
            @method('PUT')

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="text-muted">Status:</span>
                @if ($complete)
                    <x-badge tone="ok" :dot="true">Kredensial lengkap</x-badge>
                @else
                    <x-badge tone="warn" :dot="true">Belum lengkap, DOI tidak didaftarkan</x-badge>
                @endif
                <x-badge :tone="$journal->crossref_mode === 'production' ? 'gold' : 'neutral'">{{ $journal->crossref_mode === 'production' ? 'Mode produksi' : 'Mode uji' }}</x-badge>
            </div>

            <x-input size="compact" name="doi_prefix" label="Prefix DOI" placeholder="10.12345" :value="old('doi_prefix', $journal->doi_prefix)" hint="Diberikan Crossref kepada penerbit. Format 10.xxxx." />

            <div class="grid gap-3 sm:grid-cols-2">
                <x-input size="compact" name="crossref_username" label="Username Crossref" autocomplete="off" :value="old('crossref_username', $journal->crossref_username)" />
                <div>
                    <x-input size="compact" type="password" name="crossref_password" label="Kata sandi Crossref" autocomplete="new-password"
                             :placeholder="$hasPassword ? 'Tersimpan, kosongkan bila tidak diubah' : ''"
                             :hint="$hasPassword ? 'Kata sandi tersimpan terenkripsi dan tidak ditampilkan ulang.' : 'Disimpan terenkripsi.'" />
                    @if ($hasPassword)
                        <label class="mt-1.5 flex items-center gap-1.5 text-xs text-ink"><input type="checkbox" name="clear_password" value="1" @checked(old('clear_password')) class="rounded border-control text-gold focus:ring-gold/30"> Hapus kata sandi tersimpan</label>
                    @endif
                </div>
            </div>

            <x-select size="compact" name="crossref_mode" label="Mode" required :options="['test' => 'Uji (test.crossref.org, DOI tidak resmi)', 'production' => 'Produksi (DOI resmi)']" :value="old('crossref_mode', $journal->crossref_mode)"
                      hint="Gunakan mode uji sampai pendaftaran berhasil dicoba. Mode produksi mewajibkan prefix, username, dan kata sandi." />

            <x-button type="submit" variant="gold" size="sm">Simpan pengaturan</x-button>
        </form>
    </x-panel>
</x-layouts.app>
