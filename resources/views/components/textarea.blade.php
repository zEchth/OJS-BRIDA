{{-- components/textarea.blade.php
     Props : name, label, value, rows, hint, size (md | sm | compact), autogrow (bawaan true: tinggi mengikuti isi teks tanpa scroll, rows menjadi tinggi minimum dan batas atas 24rem, lebih dari itu kolom bisa digulir; :autogrow="false" mengembalikan kolom dengan tinggi tetap yang bisa ditarik)
     Bila atribut maxlength diisi, penghitung karakter tampil di kanan bawah dan berubah kuning mendekati batas. --}}
@props(['name', 'label' => null, 'value' => null, 'rows' => 4, 'hint' => null, 'size' => 'md', 'autogrow' => true])

@php
    $small       = $size === 'sm';
    $compact     = $size === 'compact';
    $hasError    = $errors->has($name);
    $required    = $attributes->has('required');
    $max         = $attributes->get('maxlength');
    $current     = (string) old($name, $value);
    $describedBy = $hasError ? $name.'-error' : ($hint ? $name.'-hint' : null);

    $state = $hasError
        ? 'border-bad focus:border-bad focus:ring-bad/15'
        : 'border-control hover:border-ink/60 focus:border-gold focus:ring-gold/20';
@endphp

<div class="group" @if ($max) x-data="{ n: {{ mb_strlen($current) }}, max: {{ (int) $max }} }" @endif>
    @if ($label)
        <label for="{{ $name }}" class="{{ $small ? 'mb-1 text-xs' : 'mb-1.5 text-sm' }} flex items-center gap-1 font-semibold text-ink transition-colors group-focus-within:text-gold-dark">
            {{ $label }}
            @if ($required)
                <span class="text-bad" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <textarea
        id="{{ $name }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($max) x-on:input="n = $el.value.length" @endif
        @if ($autogrow)
            x-data="{ fit() { const el = this.$el; if (! el.offsetWidth) return; el.style.height = 'auto'; el.style.height = (el.scrollHeight + el.offsetHeight - el.clientHeight) + 'px'; el.style.overflowY = el.scrollHeight > el.clientHeight + 1 ? 'auto' : 'hidden'; } }"
            x-init="fit(); new ResizeObserver(() => { if ($el.offsetWidth !== $el._w) { $el._w = $el.offsetWidth; fit(); } }).observe($el)"
            x-on:input.passive="fit()"
        @endif
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => 'block w-full '.($autogrow ? 'resize-none overflow-hidden max-h-96' : 'resize-y').' rounded-md border bg-white '.($small ? 'px-2.5 py-1.5 text-xs' : ($compact ? 'px-3 py-2 text-sm' : 'px-4 py-3 text-sm')).' leading-relaxed text-ink shadow-xs transition duration-200 placeholder:text-muted focus:outline-none focus:ring-4 disabled:cursor-not-allowed disabled:bg-sand disabled:text-muted '.$state]) }}
    >{{ $current }}</textarea>

    @if (($hint && ! $hasError) || $max)
        <div class="mt-1.5 flex items-start justify-between gap-3 text-xs">
            @if ($hint && ! $hasError)
                <p id="{{ $name }}-hint" class="text-muted">{{ $hint }}</p>
            @else
                <span></span>
            @endif

            @if ($max)
                <p class="shrink-0 tabular-nums transition-colors" x-bind:class="n >= max * 0.9 ? 'font-semibold text-warn' : 'text-muted'">
                    <span x-text="n">{{ mb_strlen($current) }}</span>/{{ (int) $max }}
                </p>
            @endif
        </div>
    @endif

    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 flex items-start gap-1.5 text-xs font-medium text-bad">
            <svg class="mt-px h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
            <span>{{ $message }}</span>
        </p>
    @enderror
</div>
