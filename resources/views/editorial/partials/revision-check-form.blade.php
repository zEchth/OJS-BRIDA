{{-- editorial/partials/revision-check-form.blade.php -- Pemeriksaan revisi author (Section Editor): form dua sesi di modal.
     Balasan dan berkas revisi dibaca di kartu "Revisi naskah" pada tab ronde, jadi kartu ini hanya menyebut revisi mana yang
     menunggu. Bila keputusan revisi dibuat sebelum ada ronde review, kartu itu tidak ada sehingga ringkasannya tampil di sini.
     Param: $revisions --}}
@php
    $recOptions  = [
        'accept'         => 'Terima: naskah layak diterbitkan',
        'minor_revision' => 'Revisi minor: perbaikan kecil',
        'major_revision' => 'Revisi major: perbaikan besar',
        'reject'         => 'Tolak: naskah tidak layak',
    ];
    $levelLabels = ['minor_revision' => 'Revisi minor', 'major_revision' => 'Revisi major'];
    $pending     = $revisions->firstWhere('status', 'submitted');
    $dlRoute     = $downloadRoute ?? 'journal.editorial.submissions.files.download';
    $roundNumber = $pending?->decision?->round?->round_number;
    $defaultReReview = (string) old('needs_re_review', $pending && $pending->decision->decision === 'major_revision' ? '1' : '0');
    $opensOnLoad = $errors->hasAny(['needs_re_review', 'confirm_anonymized', 'forward_supplementary_ids', 'forward_supplementary_ids.*', 'recommendation', 'comments_to_eic', 'check_notes', 'revision']) || old('needs_re_review') !== null;
@endphp

<div class="mb-6" x-data="{ open: {{ $opensOnLoad ? 'true' : 'false' }}, reReview: '{{ $defaultReReview }}' }" x-on:keydown.escape.window="open = false">
    <div class="overflow-hidden rounded-lg border border-gold/50 bg-white shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
            <div>
                <h3 class="text-sm font-bold tracking-tight text-ink">Periksa revisi</h3>
                <p class="mt-0.5 text-2xs text-muted">Nilai revisi author. Jika perlu, mulai ronde review baru; jika tidak, kirim rekomendasi baru ke EIC.</p>
            </div>
            <div class="flex items-center gap-2">
                @if ($roundNumber)
                    {{-- Lewat event, bukan hanya tautan: tautan ke alamat yang sama tidak menggulir lagi saat diklik ulang --}}
                    <x-button variant="outline" size="sm" href="#revisi-ronde-{{ $roundNumber }}"
                              x-on:click.prevent="$dispatch('reveal-in-round', { round: {{ $roundNumber }}, target: 'revisi-ronde-{{ $roundNumber }}' })">Lihat revisi &amp; komentar</x-button>
                @endif
                <x-button type="button" variant="gold" size="sm" x-on:click="open = true">Periksa revisi</x-button>
            </div>
        </div>

        @if ($pending)
            <div class="space-y-2 border-t border-line bg-info-soft/30 px-4 py-3 text-xs">
                <p class="font-semibold text-ink">Revisi ke-{{ $pending->revision_number }} ({{ $levelLabels[$pending->decision->decision] ?? 'Revisi' }}) · dikirim {{ \App\Support\Wita::format($pending->submitted_at) }}</p>
                @unless ($roundNumber)
                    <p class="whitespace-pre-line text-ink-soft"><span class="font-semibold text-ink-soft">Balasan author:</span> {{ $pending->author_response }}</p>
                    <ul class="flex flex-wrap gap-x-4 gap-y-1">
                        @foreach ($pending->files as $file)
                            <li class="flex items-center gap-1"><x-icon name="paperclip" class="h-3 w-3 text-muted" /><a href="{{ route($dlRoute, [$journal, $submission, $file]) }}" class="font-semibold text-ink underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                                <span class="text-2xs text-muted">{{ $file->revisionLabel() }}</span></li>
                        @endforeach
                    </ul>
                @endunless
            </div>
        @endif
    </div>

    <div x-show="open" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="check-modal-title">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="open" x-transition.opacity.duration.150ms x-on:click="open = false" aria-hidden="true"></div>

        <form method="POST" action="{{ route('journal.editorial.assigned.revision-check', [$journal, $submission]) }}"
              data-confirm="Simpan hasil pemeriksaan? Tindakan ini tidak dapat diubah."
              x-show="open" x-transition.duration.150ms
              class="relative flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-xl border border-line-strong bg-white shadow-pop">
            @csrf

            <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                <h2 id="check-modal-title" class="text-sm font-bold tracking-tight text-ink">Periksa revisi</h2>
                <button type="button" class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-ink" x-on:click="open = false" aria-label="Tutup"><x-icon name="x" class="h-5 w-5" /></button>
            </header>

            <div class="space-y-5 overflow-y-auto px-5 py-4 text-sm">
                <section class="space-y-4" aria-labelledby="check-step-1">
                    <h3 id="check-step-1" class="flex items-center gap-2 text-sm font-bold text-ink"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-navy text-xs text-white">1</span> Hasil pemeriksaan</h3>

                    @if ($pending)
                        <p class="text-xs text-muted">Keputusan EIC sebelumnya: <strong>{{ $levelLabels[$pending->decision->decision] ?? '-' }}</strong>. {{ $pending->decision->decision === 'major_revision' ? 'Revisi major biasanya perlu review ulang.' : 'Revisi minor biasanya tidak perlu review ulang.' }}</p>
                    @endif

                    @if ($errors->has('revision'))
                        <x-alert type="error">{{ $errors->first('revision') }}</x-alert>
                    @endif

                    <x-select name="needs_re_review" label="Apakah revisi perlu direview ulang?" required x-model="reReview" :value="$defaultReReview"
                              :options="['1' => 'Perlu review ulang: ronde baru, reviewer sebelumnya diundang otomatis', '0' => 'Tidak perlu review ulang: kirim rekomendasi baru ke EIC']" />

                    <div x-show="reReview === '1'" x-cloak class="space-y-4">
                        @php $supplements = $pending?->files->where('file_type', \App\Models\SubmissionFile::TYPE_SUPPLEMENTARY) ?? collect(); @endphp
                        @if ($supplements->isNotEmpty())
                            @include('editorial.partials.forward-supplementary', ['supplements' => $supplements, 'disabledWhen' => "reReview !== '1'"])
                        @endif
                        <div>
                        <x-checkbox name="confirm_anonymized" value="1" x-bind:required="reReview === '1'" :checked="(bool) old('confirm_anonymized')"
                                    label="Saya sudah memeriksa bahwa berkas revisi dan balasan author tidak memuat identitas penulis."
                                    description="Periksa isi, header, footer, properti dokumen, serta nama pada Track Changes dan komentar." />
                        @error('confirm_anonymized') <p class="mt-1 text-xs font-medium text-bad">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div x-show="reReview === '0'" x-cloak class="space-y-4">
                        <x-select name="recommendation" label="Rekomendasi untuk EIC" :options="$recOptions" :value="old('recommendation')" placeholder="Pilih rekomendasi" />
                        <x-textarea name="comments_to_eic" label="Komentar untuk EIC (opsional)" rows="3" maxlength="5000" :value="old('comments_to_eic')" />
                    </div>
                </section>

                <section class="space-y-3 rounded-xl border border-warn/25 bg-warn-soft/50 p-4" aria-labelledby="check-step-2">
                    <h3 id="check-step-2" class="flex items-center gap-2 text-sm font-bold text-ink"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-warn text-xs text-white">2</span> Catatan pemeriksaan <span class="flex items-center gap-1 text-xs font-semibold text-warn"><x-icon name="lock" class="h-3.5 w-3.5" /> tidak terlihat author</span></h3>
                    <x-textarea name="check_notes" label="Catatan pemeriksaan (opsional)" rows="3" maxlength="5000" :value="old('check_notes')" />
                </section>
            </div>

            <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
                <x-button type="button" variant="outline" size="sm" x-on:click="open = false">Batal</x-button>
                <x-button type="submit" variant="gold" size="sm"><span x-text="reReview === '1' ? 'Mulai ronde review baru' : 'Kirim ke EIC'">Kirim ke EIC</span></x-button>
            </footer>
        </form>
    </div>
</div>
