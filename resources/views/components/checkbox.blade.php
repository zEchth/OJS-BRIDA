{{-- components/checkbox.blade.php
     Kotak centang bergaya OJS BRIDA (emas saat dicentang, ada keadaan indeterminate).
     Props : label, description. Teks label juga bisa lewat slot (mis. berisi x-text Alpine).
     Atribut lain (name, value, form, x-model, :checked, aria-label, ...) diteruskan ke <input>. --}}
@props(['label' => null, 'description' => null])

@php $hasText = $label || $slot->isNotEmpty(); @endphp

<label class="group inline-flex items-start gap-3 text-sm text-ink {{ $hasText ? 'cursor-pointer' : '' }}">
    <span class="relative mt-0.5 flex h-5 w-5 shrink-0">
        <input type="checkbox" {{ $attributes->merge(['class' => 'peer absolute inset-0 z-10 h-full w-full cursor-pointer appearance-none opacity-0 disabled:cursor-not-allowed']) }}>

        <span class="pointer-events-none h-5 w-5 rounded-md border border-control bg-white shadow-xs transition duration-150 peer-hover:border-gold/60 peer-checked:border-gold peer-checked:bg-gold peer-indeterminate:border-gold peer-indeterminate:bg-gold peer-focus-visible:ring-2 peer-focus-visible:ring-gold/50 peer-focus-visible:ring-offset-2 peer-disabled:opacity-50 site-public:peer-hover:border-maroon/60 site-public:peer-checked:border-maroon site-public:peer-checked:bg-maroon"></span>

        <svg class="pointer-events-none absolute inset-0 m-auto h-3.5 w-3.5 scale-50 text-white opacity-0 transition duration-150 peer-checked:scale-100 peer-checked:opacity-100" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
        <svg class="pointer-events-none absolute inset-0 m-auto h-3.5 w-3.5 scale-50 text-white opacity-0 transition duration-150 peer-indeterminate:scale-100 peer-indeterminate:opacity-100" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14"/></svg>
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
