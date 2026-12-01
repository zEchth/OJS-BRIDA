{{-- author/partials/anonymity-guide.blade.php -- Panduan menghapus identitas penulis dari berkas sebelum diunggah (semua
     jurnal double blind; aplikasi tidak membersihkan isi berkas). Dipakai di wizard unggah naskah dan form revisi.
     Param: $note (opsional, kalimat penutup) --}}
<div role="note" class="rounded-lg border border-l-4 border-warn/30 border-l-warn bg-warn-soft px-4 py-3 text-xs text-ink-soft">
    <p class="text-sm font-semibold text-ink">Hapus identitas penulis sebelum mengunggah</p>
    <p class="mt-1">Reviewer tidak boleh mengetahui siapa penulisnya. Periksa berkas Anda:</p>
    <ul class="mt-1 list-disc space-y-0.5 pl-4">
        <li>Nama, afiliasi, dan email di halaman depan</li>
        <li>Header, footer, dan ucapan terima kasih</li>
        <li>Properti dokumen di Word: <span class="font-semibold">File → Info → Check for Issues → Inspect Document</span>, lalu hapus <span class="font-semibold">Document Properties and Personal Information</span></li>
        <li>Properti dokumen di LibreOffice: <span class="font-semibold">File → Properties → General</span>, hilangkan centang <span class="font-semibold">Apply user data</span> lalu tekan <span class="font-semibold">Reset Properties</span></li>
        <li>Berkas PDF dibuat dari dokumen yang sudah dibersihkan</li>
        <li>Berkas pendukung juga, termasuk properti Excel dan isi ZIP, karena editor dapat meneruskannya ke reviewer</li>
    </ul>
    @isset($note)
        <p class="mt-1">{{ $note }}</p>
    @endisset
</div>
