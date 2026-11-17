{{-- components/reviewer-tabs.blade.php
     Tab menu Review untuk Reviewer: Undangan, Berjalan, dan Riwayat, dengan kartu ringkasan di atasnya. Undangan dan Berjalan memuat jumlahnya.
     Hanya dipakai di rute ber-middleware role:reviewer, jadi tidak memeriksa peran lagi.
     Halaman yang sudah menghitung kartunya mengirim lewat props stats.
     Props : journal, active (invitations | active | history), stats (opsional) --}}
@props(['journal', 'active' => 'invitations', 'stats' => null])

@php
    $user   = auth()->user();
    $stats  = $stats ?? \App\Support\ReviewerStats::for($user, $journal);
    $counts = \App\Support\ReviewerQueueCounts::for($user, $journal);
@endphp

<x-stat-grid :stats="$stats" />

<x-tab-nav label="Review" :active="$active" class="mt-6" :tabs="[
    'invitations' => ['label' => 'Undangan', 'url' => route('journal.review.invitations', $journal), 'count' => $counts['invitations']],
    'active'      => ['label' => 'Berjalan', 'url' => route('journal.review.active', $journal), 'count' => $counts['active']],
    'history'     => ['label' => 'Riwayat', 'url' => route('journal.review.history', $journal)],
]" />
