{{-- components/toggle.blade.php
     Sakelar aktif/nonaktif. Props: label, description (atau isi lewat slot).
     Atribut lain (name, value, :checked, x-model, aria-label, ...) diteruskan ke <input type="checkbox">. --}}
@props(['label' => null, 'description' => null])

@php $hasText = $label || $slot->isNotEmpty(); @endphp

<label class="group inline-flex items-start gap-3 text-sm text-ink {{ $hasText ? 'cursor-pointer' : '' }}">
    <span class="relative -mt-0.5 inline-flex h-6 w-11 shrink-0">
        <input type="checkbox" role="switch" {{ $attributes->merge(['class' => 'peer absolute inset-0 z-10 h-full w-full cursor-pointer appearance-none opacity-0 disabled:cursor-not-allowed']) }}>
        <span class="pointer-events-none absolute inset-0 rounded-full bg-muted/40 transition-colors duration-200 peer-checked:bg-gold peer-focus-visible:ring-2 peer-focus-visible:ring-gold/60 peer-focus-visible:ring-offset-2 peer-disabled:opacity-50"></span>
        <span class="pointer-events-none absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-200 peer-checked:translate-x-5"></span>
    </span>

    @if ($hasText)
        <span class="select-none leading-5">
            <span class="font-semibold">{{ $label }}{{ $slot }}</span>
            @if ($description)
                <span class="mt-0.5 block text-xs font-normal leading-snug text-muted">{{ $description }}</span>
            @endif
        </span>
    @endif
</label>
