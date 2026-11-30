{{-- Sidebar halaman publik jurnal: akreditasi, Diindeks oleh, Quick Menu, template manuskrip, dan Tools.
     Kelompok tautan tanpa item aktif tidak ditampilkan. --}}
@props(['journal'])

@php
    $menu      = $journal->pages()->where('is_active', true)->get(['id', 'slug', 'title']);
    $templates = $journal->templates()->where('is_active', true)->get(['id', 'label', 'file_name', 'url']);
    $dots      = ['bg-maroon', 'bg-info', 'bg-ok'];
    $activeSlug = request()->route('slug');
    $accreditation = $journal->currentAccreditation;
    $links     = $journal->links()->where('is_active', true)->get()->each->setRelation('journal', $journal)->groupBy('group');
@endphp

<aside class="space-y-4">
    <section class="rounded-xl border border-line-strong bg-white p-panel" data-reveal style="--reveal-delay: 0ms">
        <h2 class="border-b-2 border-maroon pb-2 text-lg font-bold tracking-tight text-ink">Acreditation</h2>
        @if ($accreditation)
            <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-ink-soft">
                <x-badge tone="warn">{{ $accreditation->label }}</x-badge>
                @if ($accreditation->valid_until)
                    <span class="text-xs text-muted">Berlaku s.d. {{ $accreditation->valid_until->translatedFormat('j F Y') }}</span>
                @endif
            </p>
            @if ($accreditation->sk_number)
                <p class="mt-2 text-xs text-muted">SK: {{ $accreditation->sk_number }}</p>
            @endif
            @if ($accreditation->sinta_url)
                <a href="{{ $accreditation->sinta_url }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block text-sm font-semibold text-info underline underline-offset-4 hover:text-maroon">Verifikasi di SINTA</a>
            @endif
        @else
            <p class="mt-2 text-sm text-ink-soft">Informasi akreditasi dan keterindeksan jurnal.</p>
        @endif
    </section>

    <x-journal-link-group delay="90" :links="$links->get(\App\Models\JournalLink::GROUP_INDEXING)" :title="\App\Models\JournalLink::groups()[\App\Models\JournalLink::GROUP_INDEXING]" />

    <section class="rounded-xl border border-line-strong bg-white p-panel" data-reveal style="--reveal-delay: 90ms">
        <h2 class="border-b-2 border-maroon pb-2 text-lg font-bold tracking-tight text-ink">Quick Menu</h2>
        @if ($menu->isEmpty())
            <p class="mt-3 text-sm text-muted">Belum ada halaman.</p>
        @else
            <ul class="mt-3 space-y-2">
                @foreach ($menu as $item)
                    <li>
                        @php $isActive = request()->routeIs('journal.page') && $activeSlug === $item->slug; @endphp
                        <a href="{{ route('journal.page', [$journal, $item->slug]) }}" @if ($isActive) aria-current="page" @endif
                           class="flex items-center gap-3 rounded-md border border-l-4 border-line-strong border-l-maroon px-3 py-2.5 text-sm font-bold uppercase tracking-wide transition {{ $isActive ? 'bg-maroon-soft text-maroon' : 'bg-white text-ink hover:bg-maroon-soft hover:text-maroon' }}">
                            {{ $item->title }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($templates->isNotEmpty())
        <section class="rounded-xl border border-line-strong bg-white p-panel" data-reveal style="--reveal-delay: 180ms">
            <h2 class="border-b-2 border-maroon pb-2 text-lg font-bold tracking-tight text-ink">Template Manuskrip</h2>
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

    <x-journal-link-group delay="270" :links="$links->get(\App\Models\JournalLink::GROUP_TOOLS)" :title="\App\Models\JournalLink::groups()[\App\Models\JournalLink::GROUP_TOOLS]" />
</aside>
