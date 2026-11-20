{{-- editorial/partials/decision-form.blade.php -- Keputusan EIC sesudah review, di dalam modal dua sesi. --}}
@php
    $decisionOptions = [
        'accept'         => 'Terima: naskah masuk tahap copyediting',
        'minor_revision' => 'Revisi minor: author memperbaiki, biasanya tanpa review ulang',
        'major_revision' => 'Revisi major: perbaikan besar, biasanya perlu review ulang',
        'reject'         => 'Tolak: keputusan final',
    ];
    $recLabels = \App\Support\ReviewTimeline::RECOMMENDATION_LABELS;
    $opensOnLoad = $errors->hasAny(['decision', 'comments_to_author', 'revision_due_date', 'forward_review_ids', 'forward_file_ids', 'internal_notes', 'confirm_without_recommendation']) || old('decision');
@endphp

<div class="mb-6" x-data="{ open: {{ $opensOnLoad ? 'true' : 'false' }}, decision: '{{ old('decision') }}' }" x-on:keydown.escape.window="open = false">
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gold/50 bg-white px-4 py-3 shadow-card">
        <div>
            <h3 class="text-sm font-bold tracking-tight text-ink">Putuskan naskah</h3>
            <p class="mt-0.5 text-2xs text-muted">Keputusan bersifat final. Surat dan komentar reviewer yang Anda teruskan akan dibaca author.</p>
        </div>
        <x-button type="button" variant="gold" size="sm" x-on:click="open = true">Putuskan naskah</x-button>
    </div>

    <div x-show="open" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="decision-modal-title">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="open" x-transition.opacity.duration.150ms x-on:click="open = false" aria-hidden="true"></div>

        <form method="POST" action="{{ route('journal.editorial.submissions.decide', [$journal, $submission]) }}"
              data-confirm="Simpan keputusan ini? Keputusan tidak dapat dibatalkan dan langsung dikirim ke author."
              x-show="open" x-transition.duration.150ms
              class="relative flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-xl border border-line-strong bg-white shadow-pop">
            @csrf

            <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                <h2 id="decision-modal-title" class="text-sm font-bold tracking-tight text-ink">Putuskan naskah</h2>
                <button type="button" class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-ink" x-on:click="open = false" aria-label="Tutup"><x-icon name="x" class="h-5 w-5" /></button>
            </header>

            <div class="space-y-5 overflow-y-auto px-5 py-4 text-sm">
                <section class="space-y-4" aria-labelledby="decision-step-1">
                    <h3 id="decision-step-1" class="flex items-center gap-2 text-sm font-bold text-ink"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-navy text-xs text-white">1</span> Keputusan untuk author</h3>

                    @if (! $hasRecommendation)
                        <x-alert type="warning">Section Editor belum mengirim rekomendasi untuk naskah ini. Anda tetap boleh memutuskan; ronde review akan ditutup.</x-alert>
                        <x-checkbox name="confirm_without_recommendation" value="1" label="Saya paham dan tetap ingin memutuskan tanpa rekomendasi Section Editor." :checked="(bool) old('confirm_without_recommendation')" />
                        @error('confirm_without_recommendation') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                    @endif

                    <x-select name="decision" label="Keputusan" required :options="$decisionOptions" :value="old('decision')" placeholder="Pilih keputusan" x-model="decision" />

                    <div x-show="decision === 'minor_revision' || decision === 'major_revision'" x-cloak>
                        <x-input type="date" name="revision_due_date" label="Tenggat revisi" :value="old('revision_due_date', $revisionDueDefault ?? '')" hint="Kosongkan bila tanpa tenggat. Tenggat hanya ditampilkan; author tetap bisa mengirim sesudahnya." />
                    </div>

                    <x-textarea name="comments_to_author" label="Surat untuk author" required rows="3" maxlength="5000" :value="old('comments_to_author')" hint="Dibaca author." />

                    @if ($decisionReviews->isNotEmpty())
                        <fieldset class="rounded-lg border border-line-strong p-4">
                            <legend class="px-1 text-sm font-semibold text-ink">Teruskan ke author</legend>
                            <p class="mb-3 text-xs text-muted">Pilih review yang komentarnya untuk author diteruskan. Author hanya melihat "Reviewer 1", "Reviewer 2", dan seterusnya, tanpa nama dan tanpa komentar rahasia.</p>
                            <ul class="space-y-3">
                                @foreach ($decisionReviews as $review)
                                    <li class="rounded-md border border-line-strong p-3 text-sm">
                                        <x-checkbox name="forward_review_ids[]" :value="$review->id" :checked="in_array($review->id, array_map('intval', old('forward_review_ids', [])), true)">
                                            {{ $review->reviewer->name }} <span class="font-normal text-muted">· {{ $recLabels[$review->recommendation] ?? $review->recommendation }}</span>
                                        </x-checkbox>
                                        <p class="mt-2 line-clamp-3 whitespace-pre-line text-xs text-ink-soft">{{ $review->comments_to_author }}</p>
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

                </section>

                <section class="space-y-3 rounded-xl border border-warn/25 bg-warn-soft/50 p-4" aria-labelledby="decision-step-2">
                    <h3 id="decision-step-2" class="flex items-center gap-2 text-sm font-bold text-ink"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-warn text-xs text-white">2</span> Catatan internal <span class="flex items-center gap-1 text-xs font-semibold text-warn"><x-icon name="lock" class="h-3.5 w-3.5" /> tidak terlihat author</span></h3>
                    <x-textarea name="internal_notes" label="Catatan internal (opsional)" rows="3" maxlength="2000" :value="old('internal_notes')" />
                </section>
            </div>

            <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
                <x-button type="button" variant="outline" size="sm" x-on:click="open = false">Batal</x-button>
                <x-button type="submit" variant="gold" size="sm">Simpan keputusan</x-button>
            </footer>
        </form>
    </div>
</div>
