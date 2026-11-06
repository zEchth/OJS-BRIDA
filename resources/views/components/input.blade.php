@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null])

<div>
    @if ($label)
        <label for="{{ $name }}" class="mb-2 block text-sm font-semibold text-ink">{{ $label }}</label>
    @endif

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        {{ $attributes->merge(['class' => 'block w-full rounded-md border bg-white px-4 py-3 text-sm text-ink placeholder:text-muted/70 focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold/30 '.($errors->has($name) ? 'border-bad' : 'border-line')]) }}
    >

    @if ($hint && ! $errors->has($name))
        <p class="mt-1 text-xs text-muted">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="mt-1 text-xs text-bad">{{ $message }}</p>
    @enderror
</div>