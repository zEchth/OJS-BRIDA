@props(['title' => null, 'subtitle' => null])

<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-xl border border-line bg-white']) }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
            <div>
                @if ($title)
                    <h2 class="text-base font-bold text-ink">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-muted">{{ $subtitle }}</p>
                @endif
            </div>

            @isset($actions)
                <div>{{ $actions }}</div>
            @endisset
        </div>
    @endif

    {{ $slot }}
</section>