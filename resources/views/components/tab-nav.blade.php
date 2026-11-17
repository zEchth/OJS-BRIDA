{{-- components/tab-nav.blade.php
     Baris tab antarhalaman (tautan biasa, bukan tab Alpine di dalam satu halaman) dengan penanda tab aktif dan jumlah opsional.
     Props : label (aria-label nav), active (key tab aktif),
             tabs ([key => ['label' => ..., 'url' => ... atau null, 'count' => ... (opsional)]];
                   url null = tab abu-abu "segera"; count tampil sebagai badge bila lebih dari 0)
     Atribut lain (mis. class="mt-6" di bawah kartu ringkasan) diteruskan ke <nav>. --}}
@props(['label', 'active', 'tabs'])

<nav {{ $attributes->merge(['class' => 'scroll-x-fancy mb-6 flex gap-1 border-b border-line']) }} aria-label="{{ $label }}">
    @foreach ($tabs as $key => $tab)
        @if ($tab['url'] ?? null)
            <a href="{{ $tab['url'] }}"
               class="inline-flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-3 text-sm font-semibold transition {{ $active === $key ? 'border-gold text-ink' : 'border-transparent text-muted hover:text-ink' }}"
               @if ($active === $key) aria-current="page" @endif>
                {{ $tab['label'] }}
                @if (($tab['count'] ?? 0) > 0)
                    <span class="rounded-full bg-gold-soft px-2 py-0.5 text-xs font-bold tabular-nums text-gold-dark ring-1 ring-inset ring-gold/25">{{ $tab['count'] }}</span>
                @endif
            </a>
        @else
            <span class="flex cursor-not-allowed items-center gap-2 whitespace-nowrap border-b-2 border-transparent px-4 py-3 text-sm font-semibold text-muted/60" title="Segera tersedia">
                {{ $tab['label'] }}
                <span class="text-[0.6875rem] font-semibold uppercase tracking-wide">segera</span>
            </span>
        @endif
    @endforeach
</nav>
