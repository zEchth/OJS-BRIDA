<x-layouts.public :title="'Editorial Team · '.$journal->name" :journal="$journal">
    <x-journal-banner :journal="$journal" />

    <div class="mx-auto max-w-page px-page py-10">
        <nav class="mb-6 text-sm text-muted" aria-label="Breadcrumb">
            <a href="{{ route('journal.home', $journal) }}" class="hover:text-ink">Home</a>
            / <span class="text-ink-soft">Editorial Team</span>
        </nav>

        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl animate-fade-up motion-reduce:animate-none">Editorial Team</h1>

        @if (filled($intro))
            {{-- $intro sudah dibersihkan oleh RichText, aman ditampilkan --}}
            <div class="rich-content mt-4 max-w-5xl animate-fade-up motion-reduce:animate-none" style="animation-delay: 100ms">{!! $intro !!}</div>
        @endif

        @forelse ($roles as $role)
            <section class="mt-10" aria-labelledby="peran-{{ $role->id }}" data-reveal>
                <h2 id="peran-{{ $role->id }}" class="border-b border-line-strong pb-2 text-sm font-bold uppercase tracking-wide text-maroon">{{ $role->name }}</h2>

                <ul class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($role->members as $member)
                        <li class="flex gap-4 rounded-xl border border-line-strong bg-white p-4" data-reveal style="--reveal-delay: {{ ($loop->index % 3) * 80 }}ms">
                            @if ($member->photoUrl())
                                <img src="{{ $member->photoUrl() }}" alt="Foto {{ $member->name }}" loading="lazy" class="h-16 w-16 shrink-0 rounded-full object-cover">
                            @else
                                <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-linear-to-br from-maroon to-maroon-deep text-lg font-bold text-white" aria-hidden="true">{{ $member->initials() }}</span>
                            @endif
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold leading-snug text-ink">{{ $member->name }}</h3>
                                @if ($member->affiliation)
                                    <p class="mt-1 text-xs leading-relaxed text-ink-soft">{{ $member->affiliation }}</p>
                                @endif
                                <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-xs font-semibold">
                                    @if ($member->orcidUrl())
                                        <a href="{{ $member->orcidUrl() }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-maroon underline decoration-maroon/40 underline-offset-2 hover:decoration-maroon">ORCID</a>
                                    @endif
                                    @if ($member->show_email && $member->email)
                                        <a href="mailto:{{ $member->email }}" class="break-all font-semibold text-maroon underline decoration-maroon/40 underline-offset-2 hover:decoration-maroon">{{ $member->email }}</a>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="mt-8 rounded-lg border border-dashed border-line-strong px-4 py-10 text-center text-sm text-muted">Tim editorial belum diisi.</p>
        @endforelse
    </div>
</x-layouts.public>
