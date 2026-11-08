{{-- Sidebar halaman publik jurnal: akreditasi, Quick Menu, template manuskrip, dan tools. --}}
@props(['journal'])

@php
    $menu      = $journal->pages()->where('is_active', true)->get(['id', 'slug', 'title']);
    $templates = $journal->templates()->where('is_active', true)->get(['id', 'label', 'file_name', 'url']);
    $dots      = ['bg-info', 'bg-gold', 'bg-navy'];
    $activeSlug = request()->route('slug');
@endphp

<aside class="space-y-4">
    <section class="rounded-xl border border-line-strong bg-white p-5">
        <h2 class="text-lg font-bold text-navy">Acreditation</h2>
        <p class="mt-2 text-sm text-ink/80">{{ $journal->accreditation ?: 'Informasi akreditasi dan keterindeksan jurnal.' }}</p>
    </section>

    <section class="rounded-xl border border-line-strong bg-white p-5">
        <h2 class="text-lg font-bold text-navy">Quick Menu</h2>
        @if ($menu->isEmpty())
            <p class="mt-3 text-sm text-muted">Belum ada halaman.</p>
        @else
            <ul class="mt-3 space-y-2">
                @foreach ($menu as $item)
                    <li>
                        @php $isActive = request()->routeIs('journal.page') && $activeSlug === $item->slug; @endphp
                        <a href="{{ route('journal.page', [$journal, $item->slug]) }}" @if ($isActive) aria-current="page" @endif
                           class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-semibold transition {{ $isActive ? 'bg-gold-light text-ink' : 'bg-cream text-navy hover:bg-sand' }}">
                            <span class="size-2 shrink-0 rounded-full {{ $dots[$loop->index % 3] }}"></span>
                            {{ $item->title }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($templates->isNotEmpty())
        <section class="rounded-xl border border-line-strong bg-white p-5">
            <h2 class="text-lg font-bold text-navy">Template Manuskrip</h2>
            <ul class="mt-3 space-y-2">
                @foreach ($templates as $template)
                    <li>
                        <a href="{{ $template->publicUrl($journal) }}" @if ($template->isLink()) target="_blank" rel="noopener noreferrer" @endif
                           class="flex items-center gap-3 rounded-lg bg-cream px-3 py-2.5 text-sm font-semibold text-info underline transition hover:bg-sand">
                            <span class="size-2 shrink-0 rounded-full {{ $dots[$loop->index % 3] }}"></span>
                            {{ $template->label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="rounded-xl border border-line-strong bg-white p-5">
        <h2 class="text-lg font-bold text-navy">Tools</h2>
        <p class="mt-2 text-sm text-ink/80">Alat pendukung untuk penulis, reviewer, dan pengelola jurnal.</p>
    </section>
</aside>
