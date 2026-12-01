{{-- components/section-editor-submission-tabs.blade.php
     Tab menu Naskah untuk Section Editor: Semua (naskah yang ditugaskan), Copyediting, dan Production. Dua tahap terakhir memuat jumlah naskahnya.
     Halaman Copyediting dipakai bersama EIC; di sana (yieldToEic) tab ini mengalah bila pengguna juga EIC, karena EIC memakai x-eic-submission-tabs.
     Kartu ringkasan tampil di atas tab pada semua tab; halaman Naskah mengirim kartunya lewat props stats.
     Props : journal, active (all | copyediting | production), stats (opsional), yieldToEic (true di halaman bersama dengan EIC)
     Baris tab hanya tampil di bawah lg; mulai lg menu yang sama ada di sidebar (App\Support\Navigation). --}}
@props(['journal', 'active' => 'all', 'stats' => null, 'yieldToEic' => false])

@php
    $user = auth()->user();
@endphp

@if ($user && $user->hasRole(\App\Enums\RoleSlug::SectionEditor, $journal) && ! ($yieldToEic && $user->hasRole(\App\Enums\RoleSlug::Eic, $journal)))
    @php
        $stats  = $stats ?? \App\Support\SectionEditorStats::for($user, $journal);
        $counts = \App\Support\SectionEditorQueueCounts::for($user, $journal);
    @endphp

    <div class="lg:mb-6">
        <x-stat-grid :stats="$stats" />

        <x-tab-nav label="Naskah" :active="$active" class="mt-6 lg:hidden" :tabs="[
            'all'         => ['label' => 'Semua', 'url' => route('journal.editorial.assigned.index', $journal)],
            'copyediting' => ['label' => 'Copyediting', 'url' => route('journal.editorial.copyediting.index', $journal), 'count' => $counts['copyediting']],
            'production'  => ['label' => 'Production', 'url' => route('journal.editorial.assigned.index', [$journal, 'filter' => 'production']), 'count' => $counts['production']],
        ]" />
    </div>
@endif
