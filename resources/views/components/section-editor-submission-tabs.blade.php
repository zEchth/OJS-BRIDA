{{-- components/section-editor-submission-tabs.blade.php
     Tab menu Naskah untuk Section Editor: Semua (naskah yang ditugaskan), Copyediting, dan Production. Dua tahap terakhir memuat jumlah naskahnya.
     Halaman Copyediting dipakai bersama EIC; di sana (yieldToEic) tab ini mengalah bila pengguna juga EIC, karena EIC memakai x-eic-submission-tabs.
     Kartu ringkasan tampil di atas tab pada semua tab; halaman Naskah mengirim kartunya lewat props stats.
     Props : journal, active (all | copyediting | production), stats (opsional), yieldToEic (true di halaman bersama dengan EIC) --}}
@props(['journal', 'active' => 'all', 'stats' => null, 'yieldToEic' => false])

@php
    $user = auth()->user();
@endphp

@if ($user && $user->hasRole(\App\Enums\RoleSlug::SectionEditor, $journal) && ! ($yieldToEic && $user->hasRole(\App\Enums\RoleSlug::Eic, $journal)))
    @php
        $stats  = $stats ?? \App\Support\SectionEditorStats::for($user, $journal);
        $counts = \App\Support\SectionEditorQueueCounts::for($user, $journal);
        $tabs   = [
            'all'         => ['Semua', route('journal.editorial.assigned.index', $journal), null],
            'copyediting' => ['Copyediting', route('journal.editorial.copyediting.index', $journal), $counts['copyediting']],
            'production'  => ['Production', route('journal.editorial.assigned.index', [$journal, 'filter' => 'production']), $counts['production']],
        ];
    @endphp

    <x-stat-grid :stats="$stats" />

    <nav class="scroll-x-fancy mb-6 mt-6 flex gap-1 border-b border-line" aria-label="Naskah">
        @foreach ($tabs as $key => [$label, $url, $count])
            <a href="{{ $url }}"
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
