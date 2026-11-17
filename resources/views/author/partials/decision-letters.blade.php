{{-- author/partials/decision-letters.blade.php -- Kartu "Keputusan" untuk author (isi tab Keputusan), diikuti revisi yang terkait dengan keputusan itu: ringkas, detail (surat EIC, komentar reviewer anonim, lampiran) dibuka lewat "Lihat detail". --}}
@foreach ($decisions as $letter)
    @php
        $text = ['Diterima' => 'text-ok', 'Revisi minor' => 'text-info', 'Revisi major' => 'text-warn', 'Ditolak' => 'text-bad'][$letter['label']] ?? 'text-ink';
    @endphp
    <section x-data="{ open: false }" class="mb-4 overflow-hidden rounded-lg border border-line-strong bg-white shadow-card">
        <header class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5" x-bind:class="open && 'border-b border-line bg-sand/60'">
            <div class="min-w-0">
                <h2 class="text-sm font-bold tracking-tight {{ $text }}">Keputusan: {{ $letter['label'] }}</h2>
                <p class="text-[0.6875rem] text-muted">Diputuskan {{ \App\Support\Wita::format($letter['decided_at']) }}</p>
            </div>
            <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[0.6875rem] font-semibold text-ink transition hover:bg-sand">
                <span x-text="open ? 'Sembunyikan' : 'Lihat detail'">Lihat detail</span>
                <x-icon name="chevron-down" class="h-3 w-3 transition-transform" x-bind:class="open && 'rotate-180'" />
            </button>
        </header>

        <div x-show="open" x-cloak class="space-y-3 p-4 text-xs">
            <div>
                <h3 class="mb-0.5 text-[0.625rem] font-bold uppercase tracking-wide text-ink/70">Surat dari editor</h3>
                <p class="whitespace-pre-line text-ink">{{ $letter['letter'] ?: 'Tanpa surat.' }}</p>
            </div>

            @if ($letter['due_date'])
                <p class="flex flex-wrap items-center gap-2"><span class="font-semibold text-ink">Tenggat revisi:</span> {{ $letter['due_date']->translatedFormat('j F Y') }} <x-due-badge :at="$letter['due_date']" urgent-only /></p>
            @endif

            @foreach ($letter['comments'] as $comment)
                <div class="rounded-md border border-line p-3">
                    <h3 class="mb-0.5 text-[0.625rem] font-bold uppercase tracking-wide text-ink/70">{{ $comment['label'] }}</h3>
                    <p class="whitespace-pre-line text-ink/90">{{ $comment['text'] }}</p>
                    @if (count($comment['files']) > 0)
                        <ul class="mt-3 space-y-1.5 border-t border-line pt-3">
                            @foreach ($comment['files'] as $attachment)
                                @php $attachmentUrl = route('submissions.decision-files.download', [$submission, $attachment['id']]); @endphp
                                <li class="flex items-center gap-2.5 rounded-lg border border-l-4 border-line-strong border-l-info bg-white px-2.5 py-1.5">
                                    <span class="min-w-0 flex-1">
                                        <a href="{{ $attachmentUrl }}" class="block truncate text-sm font-semibold text-ink underline decoration-gold underline-offset-2">{{ $attachment['name'] }}</a>
                                        <span class="block text-xs text-muted">Lampiran keputusan</span>
                                    </span>
                                    <a href="{{ $attachmentUrl }}" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-line-strong text-ink transition hover:bg-sand" title="Unduh {{ $attachment['name'] }}" aria-label="Unduh {{ $attachment['name'] }}"><x-icon name="download" class="h-4 w-4" /></a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    @php
        $linkedSent = $revisions->where('editorial_decision_id', $letter['id']);
        $linkedActive = $canRevise && $activeRevision?->editorial_decision_id === $letter['id'];
    @endphp
    @if ($linkedActive || $linkedSent->isNotEmpty())
        <div class="mb-4 ml-3 border-l-2 border-line-strong pl-4 sm:ml-5">
            @if ($linkedActive)
                @include('author.partials.revision-form')
            @endif
            @include('author.partials.revisions', ['revisions' => $linkedSent])
        </div>
    @endif
@endforeach
