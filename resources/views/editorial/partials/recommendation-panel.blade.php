{{-- editorial/partials/recommendation-panel.blade.php -- Rekomendasi Section Editor ke EIC: form kirim dan rekomendasi terkirim. --}}
@php
    $labels = ['accept' => 'Terima', 'minor_revision' => 'Revisi minor', 'major_revision' => 'Revisi major', 'reject' => 'Tolak'];
@endphp
<x-panel class="mb-6" title="Rekomendasi ke EIC" subtitle="Rekomendasi bersifat masukan; keputusan akhir ada pada EIC.">
    @foreach ($recommendations as $sent)
        <div class="border-b border-line px-5 py-4 text-sm last:border-b-0">
            <p><x-badge tone="gold">{{ $labels[$sent->recommendation] ?? $sent->recommendation }}</x-badge>
                <span class="ml-2 text-xs text-muted">Dikirim {{ $sent->created_at->translatedFormat('j M Y H:i') }}</span></p>
            <p class="mt-2 whitespace-pre-line text-ink/80">{{ $sent->comments_to_eic ?: 'Tanpa komentar.' }}</p>
        </div>
    @endforeach

    @if ($canRecommend)
        @if ($completedCount === 0)
            <p class="px-5 py-4 text-sm text-muted">Rekomendasi bisa dikirim setelah minimal satu review selesai.</p>
        @else
            <form method="POST" action="{{ route('journal.editorial.assigned.recommendation.store', [$journal, $submission]) }}" class="space-y-4 p-5">
                @csrf
                <div>
                    <p class="mb-2 text-sm font-semibold text-ink">Rekomendasi</p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($labels as $value => $label)
                            <x-radio-card name="recommendation" :value="$value" :label="$label" :checked="old('recommendation') === $value" />
                        @endforeach
                    </div>
                    @error('recommendation') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
                <x-textarea name="comments_to_eic" label="Komentar untuk EIC (opsional)" rows="4" maxlength="5000" :value="old('comments_to_eic')" />
                @if ($activeCount > 0)
                    <x-alert type="warning">Masih ada {{ $activeCount }} undangan reviewer yang berjalan. Setelah rekomendasi dikirim, ronde ditutup dan review yang belum masuk tidak dapat dikirim lagi.</x-alert>
                    <x-checkbox name="confirm_active" value="1" label="Saya paham dan tetap ingin mengirim rekomendasi." :checked="(bool) old('confirm_active')" />
                    @error('confirm_active') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                @endif
                <div class="flex justify-end">
                    <x-button type="submit" variant="gold" data-confirm="Kirim rekomendasi ke EIC? Rekomendasi tidak dapat diubah dan ronde review ditutup.">Kirim rekomendasi</x-button>
                </div>
            </form>
        @endif
    @endif
</x-panel>
