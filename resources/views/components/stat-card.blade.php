{{-- components/stat-card.blade.php
     Props : label, value, tone (warn|bad|ok), hint, icon (opsional), href (opsional, kartu jadi tautan), delay (ms, untuk urutan masuk)
     Angka dihitung naik sekali saat halaman dibuka (dilewati bila pengguna memilih "kurangi gerak"). --}}
@props(['label', 'value', 'tone' => null, 'hint' => null, 'icon' => null, 'href' => null, 'delay' => 0])

@php
    $t = match ($tone) {
        'warn'  => ['text' => 'text-warn', 'chip' => 'bg-warn-soft text-warn', 'bar' => 'bg-warn'],
        'bad'   => ['text' => 'text-bad',  'chip' => 'bg-bad-soft text-bad',   'bar' => 'bg-bad'],
        'ok'    => ['text' => 'text-ok',   'chip' => 'bg-ok-soft text-ok',     'bar' => 'bg-ok'],
        default => ['text' => 'text-ink',  'chip' => 'bg-gold-soft text-gold-dark', 'bar' => 'bg-gold'],
    };

    $numeric   = is_numeric($value);
    $formatted = $numeric ? number_format((float) $value, 0, ',', '.') : $value;
    $tag       = $href ? 'a' : 'div';

    $interactive = $href
        ? 'motion-safe:hover:-translate-y-0.5 hover:border-gold/40 hover:shadow-card-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 focus-visible:ring-offset-2'
        : '';

    // Garis aksen: selalu tampil bila kartu bernada (warn/bad/ok); untuk kartu tautan muncul saat disorot.
    $barState = $tone ? 'scale-x-100' : ($href ? 'scale-x-0 group-hover:scale-x-100' : 'scale-x-0');
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    style="animation-delay: {{ (int) $delay }}ms"
    {{ $attributes->merge(['class' => 'group relative block overflow-hidden rounded-xl border border-line-strong bg-white px-4 py-5 shadow-card transition duration-300 ease-out animate-fade-up motion-reduce:animate-none '.$interactive]) }}
>
    <span class="absolute inset-x-0 top-0 h-0.5 origin-left transition-transform duration-300 {{ $t['bar'] }} {{ $barState }}" aria-hidden="true"></span>

    <div class="flex items-start justify-between gap-2">
        <p class="text-xs font-bold uppercase leading-snug tracking-wide text-muted">{{ $label }}</p>

        @if ($icon)
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg transition duration-300 {{ $t['chip'] }} {{ $href ? 'group-hover:scale-110' : '' }}">
                <x-icon :name="$icon" class="h-4 w-4" />
            </span>
        @endif
    </div>

    @if ($numeric)
        <p
            class="mt-2.5 text-xl font-bold tabular-nums tracking-tight {{ $t['text'] }}"
            x-data="{
                shown: '{{ $formatted }}',
                init() {
                    const to = {{ (int) $value }};
                    if (to <= 0 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                    const fmt = new Intl.NumberFormat('id-ID');
                    const start = performance.now();
                    const duration = 800;
                    this.shown = '0';
                    const tick = (now) => {
                        const p = Math.min((now - start) / duration, 1);
                        this.shown = fmt.format(Math.round(to * (1 - Math.pow(1 - p, 3))));
                        if (p < 1) requestAnimationFrame(tick);
                    };
                    requestAnimationFrame(tick);
                }
            }"
            x-text="shown"
        >{{ $formatted }}</p>
    @else
        <p class="mt-2.5 text-xl font-bold tracking-tight {{ $t['text'] }}">{{ $formatted }}</p>
    @endif

    @if ($hint)
        <p class="mt-0.5 text-[0.6875rem] text-muted">{{ $hint }}</p>
    @endif

    @if ($href)
        <svg class="absolute bottom-3 right-3 h-3.5 w-3.5 -translate-x-1 text-gold opacity-0 transition duration-300 group-hover:translate-x-0 group-hover:opacity-100" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
    @endif
</{{ $tag }}>
