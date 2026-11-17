{{-- components/accreditation-fields.blade.php
     Isian akreditasi SINTA (peringkat, nomor SK, masa berlaku, tautan profil). Dipakai di Atur Jurnal dan form Admin Sistem (peringatan statusnya: x-accreditation-alert).
     Prefill dari catatan terbaru (termasuk yang sudah kedaluwarsa) agar pengelola bisa memperbaruinya. Props: journal. --}}
@props(['journal', 'anchor' => true])

@php
    $latest = $journal->exists ? $journal->accreditations()->first() : null;
    $date   = fn (string $field) => $latest?->{$field}?->toDateString();
@endphp

<div @if ($anchor) id="akreditasi" @endif class="space-y-4 sm:col-span-2 scroll-mt-24">
    <div class="grid gap-5 sm:grid-cols-2">
        <x-select size="compact" name="accreditation_rank" label="Akreditasi SINTA" :value="old('accreditation_rank', $latest?->rank)" placeholder="Belum terakreditasi"
                  :options="[1 => 'SINTA 1', 2 => 'SINTA 2', 3 => 'SINTA 3', 4 => 'SINTA 4', 5 => 'SINTA 5', 6 => 'SINTA 6']"
                  hint="Kosongkan bila jurnal belum terakreditasi. Mengubah peringkat atau nomor SK menyimpan riwayat akreditasi sebelumnya." />
        <x-input size="compact" name="accreditation_sk" label="Nomor SK akreditasi" :value="old('accreditation_sk', $latest?->sk_number)" placeholder="Wajib bila peringkat dipilih" />
        <x-input size="compact" type="date" name="accreditation_valid_from" label="Berlaku mulai" :value="old('accreditation_valid_from', $date('valid_from'))" />
        <x-input size="compact" type="date" name="accreditation_valid_until" label="Berlaku sampai" :value="old('accreditation_valid_until', $date('valid_until'))"
                 hint="Peringkat otomatis disembunyikan dari publik setelah tanggal ini." />
        <div class="sm:col-span-2">
            <x-input size="compact" type="url" name="accreditation_sinta_url" label="Tautan profil jurnal di SINTA" :value="old('accreditation_sinta_url', $latest?->sinta_url)"
                     placeholder="https://sinta.kemdiktisaintek.go.id/journals/profile/..." hint="Opsional. Dipakai pengunjung untuk memverifikasi peringkat." />
        </div>
    </div>
</div>
