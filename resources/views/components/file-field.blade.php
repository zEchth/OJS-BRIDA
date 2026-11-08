{{-- components/file-field.blade.php
     Props : name, label, hint, accept
     Kolom unggah berkas dengan pesan error; form induk wajib memakai enctype="multipart/form-data". --}}
@props(['name', 'label' => null, 'hint' => null, 'accept' => null])

@php
    $hasError    = $errors->has($name);
    $required    = $attributes->has('required');
    $describedBy = $hasError ? $name.'-error' : ($hint ? $name.'-hint' : null);
@endphp

<div class="group">
    @if ($label)
        <label for="{{ $name }}" class="mb-1.5 flex items-center gap-1 text-sm font-semibold text-ink">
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
        {{ $attributes->merge(['class' => 'block w-full cursor-pointer rounded-md border bg-white text-sm text-ink shadow-xs file:mr-4 file:cursor-pointer file:border-0 file:bg-sand file:px-4 file:py-2 file:text-sm file:font-semibold file:text-ink hover:file:bg-line '.($hasError ? 'border-bad' : 'border-control')]) }}
    >

    @if ($hint && ! $hasError)
        <p id="{{ $name }}-hint" class="mt-1.5 text-xs text-muted">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p>
    @enderror
</div>
