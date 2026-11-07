{{-- editorial/partials/review-versions.blade.php -- Riwayat versi sebuah review (terbaru di atas). Hanya untuk reviewer pemilik, Section Editor, dan EIC. --}}
<details class="mt-1 text-xs text-ink/80">
    <summary class="cursor-pointer font-semibold text-ink">Riwayat versi ({{ $revisions->count() }})</summary>
    <ol class="mt-2 space-y-3">
        @foreach ($revisions->sortByDesc('version_number') as $revision)
            <li class="rounded-lg border border-line-strong p-3">
                <p class="font-semibold text-ink">
                    Versi {{ $revision->version_number }}
                    @if ($loop->first) <x-badge tone="gold">Terbaru</x-badge> @endif
                    <span class="font-normal text-muted">· {{ $revision->created_at->translatedFormat('j F Y H:i') }}</span>
                </p>
                <p class="mt-1">Rekomendasi: <strong>{{ (new \App\Models\Review(['recommendation' => $revision->recommendation]))->recommendationLabel() }}</strong></p>
                <p class="mt-2 font-semibold">Komentar untuk author</p>
                <p class="whitespace-pre-line">{{ $revision->comments_to_author }}</p>
                <p class="mt-2 font-semibold">Komentar untuk editor (rahasia)</p>
                <p class="whitespace-pre-line">{{ $revision->comments_to_editor ?: '-' }}</p>
                @if (! empty($revision->files))
                    <p class="mt-2 font-semibold">Lampiran</p>
                    <ul class="list-disc pl-4">
                        @foreach ($revision->files as $file)
                            <li>{{ $file['file_name'] ?? '-' }}</li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ol>
</details>
