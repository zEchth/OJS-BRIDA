@props(['title', 'subtitle' => null, 'wide' => false])

<div {{ $attributes->merge(['class' => 'relative w-full '.($wide ? 'max-w-3xl' : 'max-w-md').' rounded-xl border border-line-strong bg-white p-panel shadow-sm sm:p-8']) }}>
    <a href="{{ route('home') }}"
       class="absolute right-4 top-4 rounded-full p-2 text-ink/60 transition hover:bg-sand hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50"
       aria-label="Tutup dan kembali ke beranda">
        <x-icon name="x" class="h-5 w-5" />
    </a>

    <div class="flex justify-center">
        <x-logo :mark-only="true" size="lg" />
    </div>

    <h1 class="mt-5 text-center text-2xl font-bold tracking-tight text-ink">{{ $title }}</h1>

    @if ($subtitle)
        <p class="mt-2 text-center text-sm text-ink-soft">{{ $subtitle }}</p>
    @endif

    <div class="mt-8">
        {{ $slot }}
    </div>
</div>