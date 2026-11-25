<x-layouts.public :title="$page->title.' · '.$journal->name" :journal="$journal">
    <x-journal-banner :journal="$journal" />

    <div class="mx-auto max-w-page px-page py-10">
        <nav class="mb-6 text-sm text-muted" aria-label="Breadcrumb">
            <a href="{{ route('journal.home', $journal) }}" class="hover:text-ink">Home</a>
            / <span class="text-ink-soft">{{ $page->title }}</span>
        </nav>

        <div class="grid gap-8 lg:grid-cols-3">
            <article class="rounded-xl border border-line-strong bg-white p-panel sm:p-8 lg:col-span-2">
                <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ $page->title }}</h1>

                @if (filled($html))
                    {{-- $html sudah dibersihkan oleh RichText, aman ditampilkan --}}
                    <div class="rich-content mt-6">{!! $html !!}</div>
                @else
                    <p class="mt-6 rounded-lg border border-dashed border-line-strong px-4 py-10 text-center text-sm text-muted">Halaman ini belum diisi.</p>
                @endif
            </article>

            <x-journal-sidebar :journal="$journal" />
        </div>
    </div>
</x-layouts.public>