{{-- components/eic-submission-tabs.blade.php
     Tab menu Naskah untuk EIC: Screening, Menunggu Keputusan, Copyediting, dan Semua. Dua antrean pertama memuat jumlah naskahnya.
     Halaman Copyediting dipakai bersama Section Editor, jadi tab hanya tampil bagi EIC jurnal ini.
     Kartu ringkasan tampil di atas tab pada semua tab (sama dengan tab Atur Jurnal); halaman yang sudah punya kartunya mengirim lewat props stats.
     Props : journal, active (screening | decisions | copyediting | all), stats (opsional) --}}
@props(['journal', 'active' => 'screening', 'stats' => null])

@if (auth()->user()?->hasRole(\App\Enums\RoleSlug::Eic, $journal))
    @php
        $stats  = $stats ?? \App\Support\EicScreeningStats::for(auth()->user(), $journal);
        $counts = \App\Support\EicQueueCounts::for($journal);
        $tabs   = [
            'screening'   => ['Screening', 'journal.editorial.screening', $counts['screening']],
            'decisions'   => ['Menunggu Keputusan', 'journal.editorial.decisions', $counts['decisions']],
            'copyediting' => ['Copyediting', 'journal.editorial.copyediting.index', null],
            'all'         => ['Semua', 'journal.editorial.submissions.index', null],
        ];
    @endphp

    <x-stat-grid :stats="$stats" />

    <nav class="scroll-x-fancy mb-6 mt-6 flex gap-1 border-b border-line" aria-label="Naskah">
        @foreach ($tabs as $key => [$label, $routeName, $count])
            <a href="{{ route($routeName, $journal) }}"
               class="inline-flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-3 text-sm font-semibold transition {{ $active === $key ? 'border-gold text-ink' : 'border-transparent text-muted hover:text-ink' }}"
               @if ($active === $key) aria-current="page" @endif>
                {{ $label }}
                @if ($count !== null && $count > 0)
                    <span class="rounded-full bg-gold-soft px-2 py-0.5 text-xs font-bold tabular-nums text-gold-dark ring-1 ring-inset ring-gold/25">{{ $count }}</span>
                @endif
            </a>
        @endforeach
    </nav>
@endif
