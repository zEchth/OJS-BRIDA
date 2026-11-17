{{-- reviewer/partials/review-modal.blade.php -- Kartu aksi dan modal dua sesi untuk mengirim atau mengubah review.
     Param: $title, $description, $buttonLabel, $submitLabel, $action, $method ('POST'|'PUT'), $recommendations, $values (recommendation, comments_to_author, comments_to_editor), $placeholder (opsional), $confirm (opsional), $requireAttachment (opsional; true = tombol pembuka nonaktif selama lampiran kosong), $withAttachments (opsional; true = lampiran review digabung di kartu ini) --}}
@php
    $fields = ['recommendation', 'comments_to_author', 'comments_to_editor'];
    $attachmentCount   = $attachmentCount ?? 0;
    $requireAttachment = $requireAttachment ?? false;
    $withAttachments   = $withAttachments ?? false;
    $blocked           = $requireAttachment && $attachmentCount === 0;
    $opensOnLoad = $errors->hasAny($fields) || old('recommendation') !== null || old('comments_to_author') !== null;
@endphp

<div class="mb-6" x-data="{ open: {{ $opensOnLoad ? 'true' : 'false' }} }" x-on:keydown.escape.window="open = false">
    <div class="rounded-lg border border-gold/50 bg-white shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
            <div>
                <h3 class="text-sm font-bold tracking-tight text-ink">{{ $title }}</h3>
                @isset($description)
                    <p class="mt-0.5 max-w-2xl text-[0.6875rem] text-muted">{{ $description }}</p>
                @endisset
                @unless ($withAttachments)
                    <p class="mt-1 flex items-center gap-1 text-[0.6875rem] font-semibold text-ink/70"><x-icon name="paperclip" class="h-3 w-3" /> {{ $attachmentCount > 0 ? $attachmentCount.' lampiran terlampir' : ($requireAttachment ? 'Lampiran wajib: unggah minimal satu berkas di panel Lampiran review' : 'Belum ada lampiran (opsional)') }}</p>
                @endunless
            </div>
            <x-button type="button" variant="gold" size="sm" x-on:click="open = true" :disabled="$blocked" :title="$blocked ? 'Unggah minimal satu lampiran terlebih dahulu' : null">{{ $buttonLabel }}</x-button>
        </div>

        @if ($withAttachments)
            <div class="border-t border-line">
                <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5 px-4 pt-3">
                    <h4 class="text-xs font-bold text-ink">Lampiran review</h4>
                    <p class="flex items-center gap-1 text-[0.6875rem] font-semibold text-ink/70"><x-icon name="paperclip" class="h-3 w-3" /> {{ $attachmentCount > 0 ? $attachmentCount.' lampiran terlampir' : ($requireAttachment ? 'Lampiran wajib: unggah minimal satu berkas' : 'Belum ada lampiran (opsional)') }}</p>
                </div>
                <p class="px-4 text-[0.6875rem] text-muted">{{ $review->status === 'completed' ? 'Menambah atau menghapus lampiran menyimpan versi baru review. Minimal satu lampiran harus tetap ada.' : 'Wajib minimal satu berkas sebelum review dapat dikirim. Maksimal '.$attachmentMax.' berkas.' }}</p>
                @include('reviewer.partials.attachments-list')
            </div>
        @endif
    </div>

    <div x-show="open" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="review-modal-title">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="open" x-transition.opacity.duration.150ms x-on:click="open = false" aria-hidden="true"></div>

        <form method="POST" action="{{ $action }}" @isset($confirm) data-confirm="{{ $confirm }}" @endisset
              x-show="open" x-transition.duration.150ms
              class="relative flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-xl border border-line-strong bg-white shadow-pop">
            @csrf
            @if ($method !== 'POST') @method($method) @endif

            <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                <h2 id="review-modal-title" class="text-sm font-bold tracking-tight text-ink">{{ $title }}</h2>
                <button type="button" class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-ink" x-on:click="open = false" aria-label="Tutup"><x-icon name="x" class="h-5 w-5" /></button>
            </header>

            <div class="space-y-5 overflow-y-auto px-5 py-4 text-sm">
                <section class="space-y-4" aria-labelledby="review-step-1">
                    <h3 id="review-step-1" class="flex items-center gap-2 text-sm font-bold text-ink"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-navy text-xs text-white">1</span> Penilaian untuk author</h3>
                    <x-select name="recommendation" label="Rekomendasi" required :options="$recommendations" :value="old('recommendation', $values['recommendation'] ?? null)" :placeholder="$placeholder ?? null" />
                    <x-textarea name="comments_to_author" label="Komentar untuk author" required rows="6" maxlength="5000" :value="old('comments_to_author', $values['comments_to_author'] ?? '')" hint="Terlihat oleh author tanpa identitas Anda. Minimal 10 karakter." />
                <p class="flex items-center gap-1.5 text-xs text-muted"><x-icon name="paperclip" class="h-3.5 w-3.5 shrink-0" /> {{ $attachmentCount > 0 ? $attachmentCount.' lampiran terlampir' : ($requireAttachment ? 'Lampiran wajib diisi' : 'Belum ada lampiran') }}. Lampiran dikelola di bagian Lampiran review pada kartu di atas.</p>
                </section>

                <section class="space-y-3 rounded-xl border border-warn/25 bg-warn-soft/50 p-4" aria-labelledby="review-step-2">
                    <h3 id="review-step-2" class="flex items-center gap-2 text-sm font-bold text-ink"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-warn text-xs text-white">2</span> Komentar untuk editor <span class="flex items-center gap-1 text-xs font-semibold text-warn"><x-icon name="lock" class="h-3.5 w-3.5" /> rahasia, tidak terlihat author</span></h3>
                    <x-textarea name="comments_to_editor" label="Komentar untuk editor (opsional)" rows="3" maxlength="5000" :value="old('comments_to_editor', $values['comments_to_editor'] ?? '')" />
                </section>
            </div>

            <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
                <x-button type="button" variant="outline" size="sm" x-on:click="open = false">Batal</x-button>
                <x-button type="submit" variant="gold" size="sm">{{ $submitLabel }}</x-button>
            </footer>
        </form>
    </div>
</div>
