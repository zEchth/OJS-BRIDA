{{-- components/select.blade.php
     Props : name, label, options ([nilai => label]), value, placeholder, hint, size (md | sm | compact), standalone (true = abaikan error dan old input; untuk filter yang namanya sama dengan kolom form lain di halaman)
     Slot  : opsi tambahan (mis. <template x-for> untuk opsi dinamis Alpine) --}}
@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null, 'hint' => null, 'size' => 'md', 'standalone' => false])

@php
    $small       = $size === 'sm';
    $compact     = $size === 'compact';
    $hasError    = ! $standalone && $errors->has($name);
    $required    = $attributes->has('required');
    $describedBy = $hasError ? $name.'-error' : ($hint ? $name.'-hint' : null);

    $state = $hasError
        ? 'border-bad focus:border-bad focus:ring-bad/15'
        : 'border-control hover:border-ink/60 focus:border-gold focus:ring-gold/20';
@endphp

<div class="group">
    @if ($label)
        <label for="{{ $name }}" class="{{ $small ? 'mb-1 text-xs' : 'mb-1.5 text-sm' }} flex items-center gap-1 font-semibold text-ink transition-colors group-focus-within:text-gold-dark">
            {{ $label }}
            @if ($required)
                <span class="text-bad" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="relative">
        <select
            id="{{ $name }}"
            name="{{ $name }}"
            @if ($hasError) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge(['class' => 'block w-full cursor-pointer appearance-none rounded-md border bg-white '.($small ? 'py-1.5 pl-2.5 pr-8 text-xs' : ($compact ? 'py-2 pl-3 pr-9 text-sm' : 'py-3 pl-4 pr-10 text-sm')).' text-ink shadow-xs transition duration-200 focus:outline-none focus:ring-4 disabled:cursor-not-allowed disabled:bg-sand disabled:text-muted '.$state]) }}
        >
            @if ($placeholder)
                <option value="">{{ $placeholder }}</option>
            @endif

            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected((string) ($standalone ? $value : old($name, $value)) === (string) $key)>{{ $text }}</option>
            @endforeach

            {{ $slot }}
        </select>

        <svg class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted transition-colors group-focus-within:text-gold" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </div>

    @if ($hint && ! $hasError)
        <p id="{{ $name }}-hint" class="{{ $small ? 'mt-1 text-[0.6875rem]' : 'mt-1.5 text-xs' }} text-muted">{{ $hint }}</p>
    @endif

    @if (! $standalone) @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 flex items-start gap-1.5 text-xs font-medium text-bad">
            <svg class="mt-px h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
            <span>{{ $message }}</span>
        </p>
    @enderror @endif
</div>
