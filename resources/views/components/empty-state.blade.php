@props(['title', 'icon' => 'search-x'])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-line bg-white px-6 py-14 text-center']) }}>
    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-sand text-gold">
        <x-icon :name="$icon" class="h-7 w-7" />
    </div>
    <h3 class="mt-5 text-2xl font-bold tracking-tight text-ink">{{ $title }}</h3>
    <div class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-ink/70">
        {{ $slot }}
    </div>
</div>