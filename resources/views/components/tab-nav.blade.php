{{-- components/tab-nav.blade.php
     Baris tab antarhalaman (tautan biasa) dengan penanda tab aktif dan jumlah opsional. Gayanya dari <x-tab>.
     Props : label (aria-label nav), active (key tab aktif),
             tabs ([key => ['label' => ..., 'url' => ... atau null, 'count' => ... (opsional)]];
                   url null = tab abu-abu "segera"; count tampil sebagai badge bila lebih dari 0),
             pillBelowLg (di bawah lg tampil sebagai pil, untuk tingkat kedua di bawah baris tab lain)
     Atribut lain (mis. class="mt-6" di bawah kartu ringkasan) diteruskan ke <nav>. --}}
@props(['label', 'active', 'tabs', 'pillBelowLg' => false])

<x-tab-list nav :label="$label" {{ $attributes->class(['mb-6', 'max-lg:gap-2 max-lg:border-b-0' => $pillBelowLg]) }}>
    @foreach ($tabs as $key => $tab)
        @if ($tab['url'] ?? null)
            <x-tab :href="$tab['url']" :pill-below-lg="$pillBelowLg" :aria-current="$active === $key ? 'page' : false">
                {{ $tab['label'] }}
                @if (($tab['count'] ?? 0) > 0)
                    <span class="rounded-full bg-gold-soft px-2 py-0.5 text-xs font-bold tabular-nums text-gold-dark ring-1 ring-inset ring-gold/25">{{ $tab['count'] }}</span>
                @endif
            </x-tab>
        @else
            <span class="flex cursor-not-allowed items-center gap-2 whitespace-nowrap border-b-2 border-transparent px-4 py-3 text-sm font-semibold text-muted/60" title="Segera tersedia">
                {{ $tab['label'] }}
                <span class="eyebrow font-semibold">segera</span>
            </span>
        @endif
    @endforeach
</x-tab-list>
