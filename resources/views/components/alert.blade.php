{{-- components/alert.blade.php
     Props : type (success|error|warning|info), title (opsional), dismissible (bawaan: true untuk success/info),
             autohide (ms; 0 = tetap tampil)
     Kesalahan dan peringatan tetap tampil sampai pengguna memperbaikinya. --}}
@props(['type' => 'info', 'title' => null, 'dismissible' => null, 'autohide' => 0])

@php
    $styles = [
        'success' => ['box' => 'border-ok/25 border-l-ok bg-ok-soft',       'icon' => 'text-ok'],
        'error'   => ['box' => 'border-bad/25 border-l-bad bg-bad-soft',    'icon' => 'text-bad'],
        'warning' => ['box' => 'border-warn/30 border-l-warn bg-warn-soft', 'icon' => 'text-warn'],
        'info'    => ['box' => 'border-info/20 border-l-info bg-info-soft', 'icon' => 'text-info'],
    ];

    $type     = array_key_exists($type, $styles) ? $type : 'info';
    $s        = $styles[$type];
    $canClose = $dismissible ?? in_array($type, ['success', 'info'], true);
    $role     = in_array($type, ['error', 'warning'], true) ? 'alert' : 'status';
@endphp

<div
    x-data="{ show: true }"
    @if ($autohide) x-init="setTimeout(() => show = false, {{ (int) $autohide }})" @endif
    x-show="show"
    x-transition:leave="transition duration-200 ease-in"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 -translate-y-1"
    role="{{ $role }}"
    {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-lg border border-l-4 px-4 py-3 text-sm shadow-card '.$s['box']]) }}
>
    <svg class="mt-0.5 h-5 w-5 shrink-0 {{ $s['icon'] }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        @switch($type)
            @case('success')
                <path d="M21.801 10A10 10 0 1 1 17 3.335"/><path d="m9 11 3 3L22 4"/>
                @break
            @case('error')
                <circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>
                @break
            @case('warning')
                <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>
                @break
            @default
                <circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>
        @endswitch
    </svg>

    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="font-semibold text-ink">{{ $title }}</p>
        @endif
        <div class="leading-relaxed text-ink-soft {{ $title ? 'mt-0.5' : '' }}">{{ $slot }}</div>
    </div>

    @if ($canClose)
        <button
            type="button"
            x-on:click="show = false"
            class="-mr-1 -mt-0.5 shrink-0 rounded p-1 text-ink/50 transition hover:bg-ink/5 hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50"
            aria-label="Tutup pemberitahuan"
        >
            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
    @endif
</div>
