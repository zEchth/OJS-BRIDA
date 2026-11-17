{{-- components/input.blade.php
     Props : name, label, type, value, hint, icon (opsional, nama ikon x-icon di sisi kiri), size (md | sm | compact; sm = kolom ringkas bertulisan kecil, compact = lebih rendah dengan text-sm),
             standalone (true = abaikan error dan old input; untuk kolom yang namanya sama dengan form lain di halaman)
     Otomatis : tanda * bila atribut required, tombol lihat/sembunyikan untuk type=password,
                label berubah emas saat kolom difokus, pesan error ditautkan lewat aria-describedby. --}}
@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'icon' => null, 'size' => 'md', 'standalone' => false])

@php
    $hasError   = ! $standalone && $errors->has($name);
    $isPassword = $type === 'password';
    $required   = $attributes->has('required');
    $describedBy = $hasError ? $name.'-error' : ($hint ? $name.'-hint' : null);

    $small   = $size === 'sm';
    $compact = $size === 'compact';
    $padding = ($icon ? 'pl-10' : ($small ? 'pl-2.5' : ($compact ? 'pl-3' : 'pl-4'))).' '.($isPassword ? 'pr-11' : ($small ? 'pr-2.5' : ($compact ? 'pr-3' : 'pr-4')));
    $box     = $small ? 'py-1.5 text-xs' : ($compact ? 'py-2 text-sm' : 'py-3 text-sm');
    $state   = $hasError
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

    <div class="relative" @if ($isPassword) x-data="{ show: false }" @endif>
        @if ($icon)
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-muted transition-colors group-focus-within:text-gold">
                <x-icon :name="$icon" class="h-4 w-4" />
            </span>
        @endif

        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($isPassword) x-bind:type="show ? 'text' : 'password'" @endif
            @if ($type !== 'password') value="{{ $standalone ? $value : old($name, $value) }}" @endif
            @if ($hasError) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge(['class' => 'block w-full rounded-md border bg-white '.$box.' text-ink shadow-xs transition duration-200 placeholder:text-muted focus:outline-none focus:ring-4 disabled:cursor-not-allowed disabled:bg-sand disabled:text-muted '.$padding.' '.$state]) }}
        >

        @if ($isPassword)
            <button
                type="button"
                x-on:click="show = ! show"
                x-bind:aria-pressed="show"
                x-bind:aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-md text-muted transition hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50"
            >
                <svg x-show="! show" class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                <svg x-show="show" x-cloak class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
            </button>
        @endif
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
