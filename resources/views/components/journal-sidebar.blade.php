{{-- Sidebar halaman publik jurnal: akreditasi, Quick Menu, template manuskrip, dan tools. --}}
@props(['journal'])

@php
    $menu      = $journal->pages()->where('is_active', true)->get(['id', 'slug', 'title']);
    $templates = $journal->templates()->where('is_active', true)->get(['id', 'label', 'file_name', 'url']);
    $dots      = ['bg-info', 'bg-gold', 'bg-navy'];
    $activeSlug = request()->route('slug');
    $accreditation = $journal->currentAccreditation;
@endphp

<aside class="space-y-4">
    <section class="rounded-xl border border-line-strong bg-white p-5">
        <h2 class="border-b-2 border-navy pb-2 text-lg font-bold text-navy">Acreditation</h2>
        @if ($accreditation)
            <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-ink/80">
                <x-badge tone="warn">{{ $accreditation->label }}</x-badge>
                @if ($accreditation->valid_until)
                    <span class="text-xs text-muted">Berlaku s.d. {{ $accreditation->valid_until->translatedFormat('j F Y') }}</span>
                @endif
            </p>
            @if ($accreditation->sk_number)
                <p class="mt-2 text-xs text-muted">SK: {{ $accreditation->sk_number }}</p>
            @endif
            @if ($accreditation->sinta_url)
                <a href="{{ $accreditation->sinta_url }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block text-sm font-semibold text-info underline underline-offset-4 hover:text-gold-dark">Verifikasi di SINTA</a>
            @endif
        @else
            <p class="mt-2 text-sm text-ink/80">Informasi akreditasi dan keterindeksan jurnal.</p>
        @endif
    </section>

    <section class="rounded-xl border border-line-strong bg-white p-5">
        <h2 class="border-b-2 border-navy pb-2 text-lg font-bold text-navy">Quick Menu</h2>
        @if ($menu->isEmpty())
            <p class="mt-3 text-sm text-muted">Belum ada halaman.</p>
        @else
            <ul class="mt-3 space-y-2">
                @foreach ($menu as $item)
                    <li>
                        @php $isActive = request()->routeIs('journal.page') && $activeSlug === $item->slug; @endphp
                        <a href="{{ route('journal.page', [$journal, $item->slug]) }}" @if ($isActive) aria-current="page" @endif
                           class="flex items-center gap-3 rounded-md border border-l-4 border-line-strong border-l-navy px-3 py-2.5 text-sm font-bold uppercase tracking-wide transition {{ $isActive ? 'bg-gold-soft text-ink' : 'bg-white text-navy hover:bg-sand' }}">
                            {{ $item->title }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($templates->isNotEmpty())
        <section class="rounded-xl border border-line-strong bg-white p-5">
            <h2 class="border-b-2 border-navy pb-2 text-lg font-bold text-navy">Template Manuskrip</h2>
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
        <h2 class="border-b-2 border-navy pb-2 text-lg font-bold text-navy">Tools</h2>
        <p class="mt-2 text-sm text-ink/80">Alat pendukung untuk penulis, reviewer, dan pengelola jurnal.</p>
    </section>
</aside>
