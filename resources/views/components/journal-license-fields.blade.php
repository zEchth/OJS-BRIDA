{{-- components/journal-license-fields.blade.php
     Isian lisensi artikel dan pemegang hak cipta jurnal. Dipakai di panel Kebijakan pada Atur Jurnal dan form jurnal
     Admin Sistem (divalidasi JournalRequest).
     Props : journal. --}}
@props(['journal'])

<div class="sm:col-span-2">
    <x-select size="compact" name="license_url" label="Lisensi artikel" :options="\App\Support\ArticleOptions::licenses()"
              :value="old('license_url', $journal->license_url)" placeholder="Belum ditetapkan"
              hint="Author menyetujui lisensi ini saat mengirim naskah, dan artikelnya terbit dengan lisensi ini. Mengganti lisensi tidak mengubah naskah yang sudah dikirim." />
</div>

<div class="sm:col-span-2">
    <x-select size="compact" name="copyright_holder" label="Pemegang hak cipta" required :options="\App\Support\ArticleOptions::copyrightHolders()"
              :value="old('copyright_holder', $journal->copyright_holder ?? \App\Models\Journal::COPYRIGHT_AUTHOR)"
              hint="Ditampilkan bersama lisensi di halaman artikel (mis. © 2026 nama penulis) dan disetujui author bersama lisensi. Jurnal open access umumnya membiarkan hak cipta pada penulis." />
</div>
