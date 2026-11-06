{{-- components/filter-chips.blade.php
     Filter aktif sebagai chip yang bisa dilepas satu per satu.
     Props: chips ([['label' => ..., 'url' => ...], ...]), clearUrl (tautan "Hapus semua"). --}}
@props(['chips', 'clearUrl'])

@if (count($chips) > 0)
    <div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }}>
        <span class="text-xs font-semibold text-muted">Filter aktif:</span>
        @foreach ($chips as $chip)
            <a href="{{ $chip['url'] }}" title="Hapus filter ini" aria-label="Hapus filter {{ $chip['label'] }}"
               class="inline-flex items-center gap-1.5 rounded-full bg-gold-soft py-1 pl-3 pr-2 text-xs font-semibold text-gold-dark ring-1 ring-inset ring-gold/25 transition hover:bg-gold/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60">
                {{ $chip['label'] }}
                <svg class="h-3 w-3" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </a>
        @endforeach
        <a href="{{ $clearUrl }}" class="ml-1 text-xs font-semibold text-muted underline-offset-4 transition hover:text-ink hover:underline">Hapus semua</a>
    </div>
@endif
