{{-- author/partials/decision-letters.blade.php -- Blok "Keputusan" untuk author: surat EIC, komentar reviewer yang diteruskan (anonim), lampiran. --}}
@foreach ($decisions as $letter)
    <x-panel class="mb-6" :title="'Keputusan: '.$letter['label']" :subtitle="'Diputuskan '.$letter['decided_at']->translatedFormat('j M Y')">
        <div class="space-y-5 p-5 text-sm">
            <div>
                <h3 class="mb-1 font-semibold text-ink">Surat dari editor</h3>
                <p class="whitespace-pre-line text-ink">{{ $letter['letter'] ?: 'Tanpa surat.' }}</p>
            </div>

            @if ($letter['due_date'])
                <p class="flex flex-wrap items-center gap-2"><span class="font-semibold text-ink">Tenggat revisi:</span> {{ $letter['due_date']->translatedFormat('j F Y') }} <x-due-badge :at="$letter['due_date']" /></p>
            @endif

            @foreach ($letter['comments'] as $comment)
                <div class="rounded-lg border border-line p-4">
                    <h3 class="mb-1 font-semibold text-ink">{{ $comment['label'] }}</h3>
                    <p class="whitespace-pre-line text-ink/90">{{ $comment['text'] }}</p>
                    @if (count($comment['files']) > 0)
                        <ul class="mt-3 list-disc space-y-1 pl-5">
                            @foreach ($comment['files'] as $attachment)
                                <li><a href="{{ route('submissions.decision-files.download', [$submission, $attachment['id']]) }}" class="underline decoration-gold underline-offset-2">{{ $attachment['name'] }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        </div>
    </x-panel>
@endforeach
