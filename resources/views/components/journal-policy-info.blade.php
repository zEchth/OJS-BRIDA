{{-- components/journal-policy-info.blade.php
     Kebijakan akses dan jenis peer review yang berlaku untuk semua jurnal (belum dapat dipilih per jurnal).
     Dipakai di panel Kebijakan pada Profil Jurnal dan form jurnal Admin Sistem.
     Props : showDescription (bawaan true; false menyembunyikan kalimat penjelas, dipakai di Admin Sistem). --}}
@props(['showDescription' => true])

@php
    $policies = [
        ['label' => 'Kebijakan akses', 'value' => 'Open access', 'desc' => 'Artikel terbit dapat dibaca dan diunduh siapa saja tanpa biaya.'],
        ['label' => 'Jenis peer review', 'value' => 'Double blind', 'desc' => 'Identitas Author dan reviewer saling disembunyikan selama review.'],
    ];
@endphp

@foreach ($policies as $policy)
    <div class="rounded-lg border border-line-strong bg-sand/70 px-4 py-3">
        <p class="text-xs font-semibold text-ink-soft">{{ $policy['label'] }}</p>
        <p class="mt-1 text-sm font-bold text-ink">{{ $policy['value'] }}</p>
        @if ($showDescription)
            <p class="mt-0.5 text-xs text-muted">{{ $policy['desc'] }}</p>
        @endif
    </div>
@endforeach
