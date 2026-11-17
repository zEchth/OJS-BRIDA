{{-- components/search-field.blade.php
     Kolom cari dengan ikon, tombol hapus, dan pintasan "/" untuk memfokuskannya.
     Props: name (bawaan q), placeholder, value (bawaan request(name)), size (md | compact). --}}
@props(['name' => 'q', 'placeholder' => 'Cari...', 'value' => null, 'size' => 'md'])

@php $small = $size === 'compact'; @endphp

<label {{ $attributes->merge(['class' => 'group flex min-w-0 items-center gap-2 rounded-md border border-control bg-white px-3 transition duration-200 hover:border-ink/30 focus-within:border-gold focus-within:ring-4 focus-within:ring-gold/20 focus-within:hover:border-gold']) }}
       x-data="{ q: @js((string) ($value ?? request($name, ''))) }"
       @keydown.slash.window="if (! ['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName)) { $event.preventDefault(); $refs.q.focus() }">
    <span class="sr-only">{{ $placeholder }}</span>
    <x-icon name="search" class="h-4 w-4 shrink-0 text-muted transition-colors group-focus-within:text-gold" />
    <input type="text" name="{{ $name }}" x-ref="q" x-model="q" autocomplete="off" placeholder="{{ $placeholder }}"
           class="min-w-0 flex-1 border-0 bg-transparent {{ $small ? 'py-2 text-sm' : 'py-3 text-sm' }} text-ink placeholder:text-muted focus:outline-none focus:ring-0">
    <button type="button" x-show="q" x-cloak @click="q = ''; $refs.q.focus(); $nextTick(() => $refs.q.dispatchEvent(new Event('input', { bubbles: true })))"
            class="rounded p-1 text-muted transition hover:bg-sand hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50"
            aria-label="Hapus kata kunci">
        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
    </button>
    <kbd x-show="! q" class="hidden rounded border border-line bg-sand px-1.5 py-0.5 text-[0.6875rem] font-semibold text-muted md:inline" title="Tekan / untuk mencari">/</kbd>
</label>
