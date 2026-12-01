{{-- components/journal-license-info.blade.php
     Tampilan hanya baca lisensi artikel dan pemegang hak cipta jurnal. Dipakai di panel Kebijakan pada Profil Jurnal dan
     detail jurnal Admin Sistem.
     Props : journal. --}}
@props(['journal'])

<x-detail-item label="Lisensi artikel">
    @if ($journal->licenseName())
        <a href="{{ $journal->license_url }}" target="_blank" rel="noopener license" class="font-semibold text-info hover:underline">{{ $journal->licenseName() }}</a>
    @else
        <span class="text-muted">Belum ditetapkan. Section Editor memilih lisensi per artikel di tahap production.</span>
    @endif
</x-detail-item>
<x-detail-item label="Pemegang hak cipta" :value="\App\Support\ArticleOptions::copyrightHolders()[$journal->copyright_holder] ?? null" />
