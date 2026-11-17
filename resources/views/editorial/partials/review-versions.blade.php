{{-- editorial/partials/review-versions.blade.php -- Riwayat versi sebuah review (terbaru di atas). Hanya untuk reviewer pemilik, Section Editor, dan EIC. --}}
<details class="mt-1 text-[0.6875rem] text-ink/80">
    <summary class="cursor-pointer font-semibold text-ink">Riwayat versi ({{ $revisions->count() }})</summary>
    <ol class="mt-2 space-y-3">
        @foreach ($revisions->sortByDesc('version_number') as $revision)
            <li class="rounded-md border border-line-strong p-2">
                <p class="font-semibold text-ink">
                    Versi {{ $revision->version_number }}
                    @if ($loop->first) <x-badge tone="gold">Terbaru</x-badge> @endif
                    <span class="font-normal text-muted">· {{ \App\Support\Wita::format($revision->created_at) }}</span>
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
