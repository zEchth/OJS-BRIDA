{{-- editorial/partials/decision-panel.blade.php -- Keputusan EIC sesudah review: form keputusan dan keputusan yang sudah dibuat. --}}
@php
    $decisionLabels = \App\Support\AuthorDecisionLetters::LABELS;
    $recLabels      = ['accept' => 'Terima', 'minor_revision' => 'Revisi minor', 'major_revision' => 'Revisi major', 'reject' => 'Tolak'];
@endphp

@foreach ($decisions as $made)
    <x-panel class="mb-6" title="Keputusan: {{ $decisionLabels[$made->decision] ?? $made->decision }}" subtitle="Diputuskan {{ $made->decided_at->translatedFormat('j M Y H:i') }} oleh {{ $made->editor->name }}">
        <dl class="divide-y divide-line">
            @if ($made->revision)
                <div class="grid gap-1 px-5 py-3 text-sm sm:grid-cols-4"><dt class="font-semibold text-ink/70">Tenggat revisi</dt><dd class="sm:col-span-3">{{ $made->revision->due_date?->translatedFormat('j F Y') ?? 'Tanpa tenggat' }}</dd></div>
            @endif
            <div class="grid gap-1 px-5 py-3 text-sm sm:grid-cols-4"><dt class="font-semibold text-ink/70">Surat untuk author</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $made->comments_to_author }}</dd></div>
            <div class="grid gap-1 px-5 py-3 text-sm sm:grid-cols-4"><dt class="font-semibold text-ink/70">Catatan internal</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $made->internal_notes ?: '-' }}</dd></div>
        </dl>
    </x-panel>
@endforeach

@if ($canDecide)
    <x-panel class="mb-6" title="Putuskan naskah" subtitle="Keputusan bersifat final. Surat dan komentar reviewer yang Anda teruskan akan dibaca author.">
        <form method="POST" action="{{ route('journal.editorial.submissions.decide', [$journal, $submission]) }}"
              data-confirm="Simpan keputusan ini? Keputusan tidak dapat dibatalkan dan langsung dikirim ke author."
              x-data="{ decision: '{{ old('decision') }}' }"
              class="space-y-5 p-5">
            @csrf

            @if (! $hasRecommendation)
                <x-alert type="warning">Section Editor belum mengirim rekomendasi untuk naskah ini. Anda tetap boleh memutuskan; ronde review akan ditutup.</x-alert>
                <x-checkbox name="confirm_without_recommendation" value="1" label="Saya paham dan tetap ingin memutuskan tanpa rekomendasi Section Editor." :checked="(bool) old('confirm_without_recommendation')" />
                @error('confirm_without_recommendation') <p class="text-xs text-danger">{{ $message }}</p> @enderror
            @endif

            <div>
                <p class="mb-2 text-sm font-semibold text-ink">Keputusan</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    <x-radio-card name="decision" value="accept" label="Terima" description="Naskah masuk tahap copyediting." x-model="decision" :checked="old('decision') === 'accept'" />
                    <x-radio-card name="decision" value="minor_revision" label="Revisi minor" description="Author memperbaiki naskah; biasanya tanpa review ulang." x-model="decision" :checked="old('decision') === 'minor_revision'" />
                    <x-radio-card name="decision" value="major_revision" label="Revisi major" description="Perbaikan besar; biasanya perlu review ulang." x-model="decision" :checked="old('decision') === 'major_revision'" />
                    <x-radio-card name="decision" value="reject" label="Tolak" description="Naskah ditolak; keputusan final." x-model="decision" :checked="old('decision') === 'reject'" />
                </div>
                @error('decision') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div x-show="decision === 'minor_revision' || decision === 'major_revision'" x-cloak>
                <x-input type="date" name="revision_due_date" label="Tenggat revisi" :value="old('revision_due_date', $revisionDueDefault ?? '')" hint="Kosongkan bila tanpa tenggat. Tenggat hanya ditampilkan; author tetap bisa mengirim sesudahnya." />
            </div>

            <x-textarea name="comments_to_author" label="Surat untuk author" required rows="5" maxlength="5000" :value="old('comments_to_author')" hint="Dibaca author." />

            @if ($decisionReviews->isNotEmpty())
                <fieldset class="rounded-lg border border-line p-4">
                    <legend class="px-1 text-sm font-semibold text-ink">Teruskan ke author</legend>
                    <p class="mb-3 text-xs text-muted">Pilih review yang komentarnya untuk author diteruskan. Author hanya melihat "Reviewer 1", "Reviewer 2", dan seterusnya, tanpa nama dan tanpa komentar rahasia.</p>
                    <ul class="space-y-3">
                        @foreach ($decisionReviews as $review)
                            <li class="rounded-md border border-line p-3 text-sm">
                                <x-checkbox name="forward_review_ids[]" :value="$review->id" :checked="in_array($review->id, array_map('intval', old('forward_review_ids', [])), true)">
                                    {{ $review->reviewer->name }} <span class="font-normal text-muted">· {{ $recLabels[$review->recommendation] ?? $review->recommendation }}</span>
                                </x-checkbox>
                                <p class="mt-2 line-clamp-3 whitespace-pre-line text-xs text-ink/80">{{ $review->comments_to_author }}</p>
                                @foreach ($review->currentFiles() as $attachment)
                                    <div class="mt-2 pl-8">
                                        <x-checkbox name="forward_file_ids[]" :value="$attachment->id" :checked="in_array($attachment->id, array_map('intval', old('forward_file_ids', [])), true)" :label="'Lampiran: '.$attachment->file_name" />
                                    </div>
                                @endforeach
                            </li>
                        @endforeach
                    </ul>
                    @error('forward_review_ids') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                    @error('forward_file_ids') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                </fieldset>
            @endif

            <x-textarea name="internal_notes" label="Catatan internal (opsional, tidak terlihat author)" rows="3" maxlength="2000" :value="old('internal_notes')" />

            <div class="flex justify-end">
                <x-button type="submit" variant="gold">Simpan keputusan</x-button>
            </div>
        </form>
    </x-panel>
@endif
