{{-- editorial/partials/recommendation-form.blade.php -- Rekomendasi Section Editor ke EIC: kartu aksi dan modal dua sesi. --}}
@php
    $recOptions  = [
        'accept'         => 'Terima: naskah layak diterbitkan',
        'minor_revision' => 'Revisi minor: perbaikan kecil',
        'major_revision' => 'Revisi major: perbaikan besar',
        'reject'         => 'Tolak: naskah tidak layak',
    ];
    $opensOnLoad = $errors->hasAny(['recommendation', 'comments_to_eic', 'confirm_active']) || old('recommendation') !== null;
@endphp

<div class="mb-6" x-data="{ open: {{ $opensOnLoad ? 'true' : 'false' }} }" x-on:keydown.escape.window="open = false">
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gold/50 bg-white px-4 py-3 shadow-card">
        <div>
            <h3 class="text-sm font-bold tracking-tight text-ink">Rekomendasi ke EIC</h3>
            <p class="mt-0.5 text-[0.6875rem] text-muted">
                {{ $completedCount === 0 ? 'Rekomendasi bisa dikirim setelah minimal satu review selesai.' : 'Rekomendasi bersifat masukan; keputusan akhir ada pada EIC.' }}
            </p>
        </div>
        @if ($completedCount > 0)
            <x-button type="button" variant="gold" size="sm" x-on:click="open = true">Kirim rekomendasi</x-button>
        @endif
    </div>

    @if ($completedCount > 0)
        <div x-show="open" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="recommendation-modal-title">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="open" x-transition.opacity.duration.150ms x-on:click="open = false" aria-hidden="true"></div>

            <form method="POST" action="{{ route('journal.editorial.assigned.recommendation.store', [$journal, $submission]) }}"
                  data-confirm="Kirim rekomendasi ke EIC? Rekomendasi tidak dapat diubah dan ronde review ditutup."
                  x-show="open" x-transition.duration.150ms
                  class="relative flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-xl border border-line-strong bg-white shadow-pop">
                @csrf

                <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                    <h2 id="recommendation-modal-title" class="text-sm font-bold tracking-tight text-ink">Kirim rekomendasi ke EIC</h2>
                    <button type="button" class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-ink" x-on:click="open = false" aria-label="Tutup"><x-icon name="x" class="h-5 w-5" /></button>
                </header>

                <div class="space-y-5 overflow-y-auto px-5 py-4 text-sm">
                    <section class="space-y-4" aria-labelledby="recommendation-step-1">
                        <h3 id="recommendation-step-1" class="flex items-center gap-2 text-sm font-bold text-ink"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-navy text-xs text-white">1</span> Rekomendasi</h3>
                        <x-select name="recommendation" label="Rekomendasi" required :options="$recOptions" :value="old('recommendation')" placeholder="Pilih rekomendasi" />
                        @if ($activeCount > 0)
                            <x-alert type="warning">Masih ada {{ $activeCount }} undangan reviewer yang berjalan. Setelah rekomendasi dikirim, ronde ditutup dan review yang belum masuk tidak dapat dikirim lagi.</x-alert>
                            <x-checkbox name="confirm_active" value="1" label="Saya paham dan tetap ingin mengirim rekomendasi." :checked="(bool) old('confirm_active')" />
                            @error('confirm_active') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                        @endif
                    </section>

                    <section class="space-y-3 rounded-xl border border-warn/25 bg-warn-soft/50 p-4" aria-labelledby="recommendation-step-2">
                        <h3 id="recommendation-step-2" class="flex items-center gap-2 text-sm font-bold text-ink"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-warn text-xs text-white">2</span> Komentar untuk EIC <span class="flex items-center gap-1 text-xs font-semibold text-warn"><x-icon name="lock" class="h-3.5 w-3.5" /> tidak terlihat author</span></h3>
                        <x-textarea name="comments_to_eic" label="Komentar untuk EIC (opsional)" rows="4" maxlength="5000" :value="old('comments_to_eic')" />
                    </section>
                </div>

                <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
                    <x-button type="button" variant="outline" size="sm" x-on:click="open = false">Batal</x-button>
                    <x-button type="submit" variant="gold" size="sm">Kirim rekomendasi</x-button>
                </footer>
            </form>
        </div>
    @endif
</div>
