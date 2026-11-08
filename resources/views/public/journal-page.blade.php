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

                {{-- $html berasal dari Markdown dengan HTML mentah dibuang, jadi aman ditampilkan --}}
                <div class="mt-6 space-y-4 text-sm leading-relaxed text-ink/90
                            [&_h1]:text-xl [&_h1]:font-bold [&_h2]:mt-6 [&_h2]:text-lg [&_h2]:font-bold [&_h3]:mt-4 [&_h3]:font-bold
                            [&_ul]:list-disc [&_ul]:space-y-1 [&_ul]:pl-6 [&_ol]:list-decimal [&_ol]:space-y-1 [&_ol]:pl-6
                            [&_a]:font-medium [&_a]:text-gold [&_a]:underline [&_blockquote]:border-l-4 [&_blockquote]:border-line [&_blockquote]:pl-4 [&_blockquote]:text-ink/70
                            [&_table]:w-full [&_th]:border [&_th]:border-line-strong [&_th]:bg-sand [&_th]:px-3 [&_th]:py-2 [&_td]:border [&_td]:border-line-strong [&_td]:px-3 [&_td]:py-2">
                    {!! $html !!}
                </div>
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