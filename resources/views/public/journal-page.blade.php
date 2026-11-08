<x-layouts.public :title="$page->title.' · '.$journal->name" :journal="$journal">
    <div class="mx-auto max-w-5xl px-6 py-10">
        <nav class="mb-6 text-sm text-muted">
            <a href="{{ route('home') }}" class="hover:text-ink">Beranda</a>
            / <a href="{{ route('journal.home', $journal) }}" class="hover:text-ink">{{ $journal->abbreviation ?: $journal->name }}</a>
            / {{ $page->title }}
        </nav>

        <div class="grid gap-8 lg:grid-cols-3">
            <article class="rounded-xl border border-line-strong bg-white p-8 lg:col-span-2">
                <h1 class="text-2xl font-bold tracking-tight text-ink">{{ $page->title }}</h1>

                @if (filled($html))
                    {{-- $html sudah dibersihkan oleh RichText, aman ditampilkan --}}
                    <div class="rich-content mt-6">{!! $html !!}</div>
                @else
                    <p class="mt-6 rounded-lg border border-dashed border-line-strong px-4 py-10 text-center text-sm text-muted">Halaman ini belum diisi.</p>
                @endif
            </article>

            <aside class="h-fit rounded-xl border border-line-strong bg-white p-5">
                <h2 class="text-base font-bold text-ink">Quick Menu</h2>
                <ul class="mt-3 space-y-1">
                    @foreach ($menu as $item)
                        <li>
                            <a href="{{ route('journal.page', [$journal, $item->slug]) }}"
                               class="block rounded-md px-3 py-2 text-sm font-medium transition {{ $item->slug === $page->slug ? 'bg-sand text-ink' : 'text-ink/80 hover:bg-cream' }}">
                                {{ $item->title }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </aside>
        </div>
    </div>
</x-layouts.public>