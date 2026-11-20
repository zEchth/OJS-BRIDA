{{-- components/empty-state.blade.php
     Props : title, icon
     Slot  : default (penjelasan + langkah berikutnya), actions (tombol, opsional) --}}
@props(['title', 'icon' => 'search-x'])

<div {{ $attributes->merge(['class' => 'group rounded-xl border border-dashed border-line-strong bg-white bg-[radial-gradient(ellipse_at_top,var(--color-gold-soft)_0%,transparent_65%)] px-6 py-14 text-center transition-colors duration-300 hover:border-gold/40']) }}>
    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-sand text-gold ring-8 ring-sand/60 transition duration-300 motion-safe:group-hover:scale-105">
        <x-icon :name="$icon" class="h-7 w-7" />
    </div>

    <h3 class="mt-5 text-2xl font-bold tracking-tight text-ink">{{ $title }}</h3>

    <div class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-ink-soft">
        {{ $slot }}
    </div>

    @isset($actions)
        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            {{ $actions }}
        </div>
    @endisset
</div>
