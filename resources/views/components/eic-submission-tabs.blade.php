{{-- components/eic-submission-tabs.blade.php
     Tab menu Naskah untuk EIC: Screening, Menunggu Keputusan, Copyediting, dan Semua. Dua antrean pertama memuat jumlah naskahnya.
     Halaman Copyediting dipakai bersama Section Editor, jadi tab hanya tampil bagi EIC jurnal ini.
     Kartu ringkasan tampil di atas tab pada semua tab (sama dengan tab Atur Jurnal); halaman yang sudah punya kartunya mengirim lewat props stats.
     Props : journal, active (screening | decisions | copyediting | all), stats (opsional)
     Baris tab hanya tampil di bawah lg; mulai lg menu yang sama ada di sidebar (App\Support\Navigation). --}}
@props(['journal', 'active' => 'screening', 'stats' => null])

@if (auth()->user()?->hasRole(\App\Enums\RoleSlug::Eic, $journal))
    @php
        $stats  = $stats ?? \App\Support\EicScreeningStats::for(auth()->user(), $journal);
        $counts = \App\Support\EicQueueCounts::for($journal, auth()->user());
    @endphp

    <div class="lg:mb-6">
        <x-stat-grid :stats="$stats" />

        <x-tab-nav label="Naskah" :active="$active" class="mt-6 lg:hidden" :tabs="[
            'screening'   => ['label' => 'Screening', 'url' => route('journal.editorial.screening', $journal), 'count' => $counts['screening']],
            'decisions'   => ['label' => 'Menunggu Keputusan', 'url' => route('journal.editorial.decisions', $journal), 'count' => $counts['decisions']],
            'copyediting' => ['label' => 'Copyediting', 'url' => route('journal.editorial.copyediting.index', $journal)],
            'all'         => ['label' => 'Semua', 'url' => route('journal.editorial.submissions.index', $journal)],
        ]" />
    </div>
@endif
