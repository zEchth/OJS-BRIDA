{{-- components/copy-editor-tabs.blade.php
     Tab menu Copyediting untuk Copy Editor: Penugasan (yang berjalan) dan Selesai, dengan kartu ringkasan di atasnya.
     Halaman yang sudah menghitung kartunya mengirim lewat props stats.
     Props : journal, active (tasks | completed), stats (opsional) --}}
@props(['journal', 'active' => 'tasks', 'stats' => null])

@php
    $user = auth()->user();
@endphp

@if ($user && $user->hasRole(\App\Enums\RoleSlug::CopyEditor, $journal))
    @php
        $stats = $stats ?? \App\Support\CopyEditorStats::for($user, $journal);
        $tabs  = [
            'tasks'     => ['Penugasan', route('journal.copyediting.index', $journal)],
            'completed' => ['Selesai', route('journal.copyediting.index', [$journal, 'filter' => 'completed'])],
        ];
    @endphp

    <x-stat-grid :stats="$stats" />

    <nav class="scroll-x-fancy mb-6 mt-6 flex gap-1 border-b border-line" aria-label="Copyediting">
        @foreach ($tabs as $key => [$label, $url])
            <a href="{{ $url }}"
               class="whitespace-nowrap border-b-2 px-4 py-3 text-sm font-semibold transition {{ $active === $key ? 'border-gold text-ink' : 'border-transparent text-muted hover:text-ink' }}"
               @if ($active === $key) aria-current="page" @endif>
                {{ $label }}
            </a>
        @endforeach
    </nav>
@endif
