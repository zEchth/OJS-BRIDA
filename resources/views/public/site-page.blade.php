<x-layouts.public :title="$title">
    <div class="mx-auto max-w-4xl px-6 py-12">
        <h1 class="text-3xl font-bold tracking-tight text-ink">{{ $title }}</h1>
        <div class="mt-2 h-1 w-14 rounded-full bg-gold" aria-hidden="true"></div>

        @if (filled($html))
            {{-- $html sudah dibersihkan oleh RichText, aman ditampilkan --}}
            <div class="rich-content mt-8">{!! $html !!}</div>
        @else
            <p class="mt-8 rounded-lg border border-dashed border-line-strong px-4 py-10 text-center text-sm text-muted">Halaman ini belum diisi.</p>
        @endif
    </div>
</x-layouts.public>
