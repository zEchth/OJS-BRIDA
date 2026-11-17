{{-- components/reviewer-tabs.blade.php
     Tab menu Review untuk Reviewer: Undangan, Berjalan, dan Riwayat, dengan kartu ringkasan di atasnya. Undangan dan Berjalan memuat jumlahnya.
     Halaman yang sudah menghitung kartunya mengirim lewat props stats.
     Props : journal, active (invitations | active | history), stats (opsional) --}}
@props(['journal', 'active' => 'invitations', 'stats' => null])

@php
    $user = auth()->user();
@endphp

@if ($user && $user->hasRole(\App\Enums\RoleSlug::Reviewer, $journal))
    @php
        $stats  = $stats ?? \App\Support\ReviewerStats::for($user, $journal);
        $counts = \App\Support\ReviewerQueueCounts::for($user, $journal);
        $tabs   = [
            'invitations' => ['Undangan', route('journal.review.invitations', $journal), $counts['invitations']],
            'active'      => ['Berjalan', route('journal.review.active', $journal), $counts['active']],
            'history'     => ['Riwayat', route('journal.review.history', $journal), null],
        ];
    @endphp

    <x-stat-grid :stats="$stats" />

    <nav class="scroll-x-fancy mb-6 mt-6 flex gap-1 border-b border-line" aria-label="Review">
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
