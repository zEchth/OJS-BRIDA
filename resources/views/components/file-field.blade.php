{{-- components/file-field.blade.php
     Props : name, label, hint, accept, size (md | sm; sm = kolom ringkas bertulisan kecil)
     Kolom unggah berkas dengan pesan error; form induk wajib memakai enctype="multipart/form-data". --}}
@props(['name', 'label' => null, 'hint' => null, 'accept' => null, 'size' => 'md'])

@php
    $small       = $size === 'sm';
    $hasError    = $errors->has($name);
    $required    = $attributes->has('required');
    $describedBy = $hasError ? $name.'-error' : ($hint ? $name.'-hint' : null);
@endphp

<div class="group">
    @if ($label)
        <label for="{{ $name }}" class="{{ $small ? 'mb-1 text-xs' : 'mb-1.5 text-sm' }} flex items-center gap-1 font-semibold text-ink">
            {{ $label }}
            @if ($required)
                <span class="text-bad" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="file"
        @if ($accept) accept="{{ $accept }}" @endif
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => 'block w-full cursor-pointer rounded-md border bg-white '.($small ? 'text-xs file:mr-3 file:px-2.5 file:py-1.5 file:text-xs' : 'text-sm file:mr-4 file:px-4 file:py-2 file:text-sm').' text-ink shadow-xs file:cursor-pointer file:border-0 file:bg-sand file:font-semibold file:text-ink hover:file:bg-line '.($hasError ? 'border-bad' : 'border-control')]) }}
    >

    @if ($hint && ! $hasError)
        <p id="{{ $name }}-hint" class="mt-1.5 text-xs text-muted">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p>
    @enderror
</div>
