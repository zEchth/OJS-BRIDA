{{-- editorial/partials/revisions-panel.blade.php -- Revisi author yang sudah dikirim (SE dan EIC) dan form pemeriksaan revisi (SE). --}}
@php
    $recLabels   = ['accept' => 'Terima', 'minor_revision' => 'Revisi minor', 'major_revision' => 'Revisi major', 'reject' => 'Tolak'];
    $levelLabels = ['minor_revision' => 'Revisi minor', 'major_revision' => 'Revisi major'];
    $dlRoute     = $downloadRoute ?? 'journal.editorial.submissions.files.download';
    $size        = fn ($bytes) => $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.').' MB' : number_format(max($bytes, 1024) / 1024, 0, ',', '.').' KB';
@endphp

@foreach ($revisions as $sent)
    <x-panel class="mb-6" :title="'Revisi ke-'.$sent->revision_number.' ('.($levelLabels[$sent->decision->decision] ?? 'Revisi').')'"
             :subtitle="($sent->submitted_at ? 'Dikirim '.$sent->submitted_at->translatedFormat('j F Y H:i') : '').($sent->due_date ? ' · tenggat '.$sent->due_date->translatedFormat('j F Y') : '')">
        <dl class="divide-y divide-line text-sm">
            <div class="grid gap-1 px-5 py-3 sm:grid-cols-4"><dt class="font-semibold text-ink/70">Balasan author</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $sent->author_response }}</dd></div>
            <div class="grid gap-1 px-5 py-3 sm:grid-cols-4">
                <dt class="font-semibold text-ink/70">Berkas revisi</dt>
                <dd class="sm:col-span-3">
                    <ul class="space-y-1">
                        @foreach ($sent->files as $file)
                            <li><a href="{{ route($dlRoute, [$journal, $submission, $file]) }}" class="font-semibold text-ink underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                                <span class="text-xs text-muted">{{ $file->file_type === \App\Models\SubmissionFile::TYPE_MANUSCRIPT ? 'Naskah revisi' : 'Berkas pendukung' }} · {{ $size($file->file_size ?? 0) }}</span></li>
                        @endforeach
                    </ul>
                </dd>
            </div>
            @if ($sent->status === 'checked')
                <div class="grid gap-1 px-5 py-3 sm:grid-cols-4"><dt class="font-semibold text-ink/70">Diperiksa</dt><dd class="sm:col-span-3">{{ $sent->checked_at?->translatedFormat('j F Y H:i') }} oleh {{ $sent->checker?->name ?? '-' }}{{ $sent->needs_re_review ? ' · perlu review ulang' : ' · tanpa review ulang' }}</dd></div>
                <div class="grid gap-1 px-5 py-3 sm:grid-cols-4"><dt class="font-semibold text-ink/70">Catatan pemeriksaan</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $sent->check_notes ?: '-' }}</dd></div>
            @endif
        </dl>
    </x-panel>
@endforeach

@if ($canCheckRevision)
    @php $pending = $revisions->firstWhere('status', 'submitted'); @endphp
    <x-panel class="mb-6" title="Periksa revisi" subtitle="Nilai revisi author. Jika perlu, mulai ronde review baru; jika tidak, kirim rekomendasi baru ke EIC.">
        <form method="POST" action="{{ route('journal.editorial.assigned.revision-check', [$journal, $submission]) }}"
              data-confirm="Simpan hasil pemeriksaan? Tindakan ini tidak dapat diubah."
              x-data="{ reReview: '{{ old('needs_re_review', $pending && $pending->decision->decision === 'major_revision' ? '1' : '0') }}' }"
              class="space-y-4 p-5">
            @csrf
            @if ($pending)
                <p class="text-xs text-muted">Keputusan EIC sebelumnya: <strong>{{ $levelLabels[$pending->decision->decision] ?? '-' }}</strong>. {{ $pending->decision->decision === 'major_revision' ? 'Revisi major biasanya perlu review ulang.' : 'Revisi minor biasanya tidak perlu review ulang.' }}</p>
            @endif
            <div>
                <p class="mb-2 text-sm font-semibold text-ink">Apakah revisi perlu direview ulang?</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    <x-radio-card name="needs_re_review" value="1" label="Perlu review ulang" description="Ronde review baru; reviewer sebelumnya diundang kembali otomatis." x-model="reReview" :checked="old('needs_re_review', $pending && $pending->decision->decision === 'major_revision' ? '1' : '0') === '1'" />
                    <x-radio-card name="needs_re_review" value="0" label="Tidak perlu review ulang" description="Kirim rekomendasi baru ke EIC." x-model="reReview" :checked="old('needs_re_review', $pending && $pending->decision->decision === 'major_revision' ? '1' : '0') === '0'" />
                </div>
                @error('needs_re_review') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <x-textarea name="check_notes" label="Catatan pemeriksaan (opsional)" rows="3" maxlength="5000" :value="old('check_notes')" />
            <div x-show="reReview === '0'" class="space-y-4">
            <div>
                <p class="mb-2 text-sm font-semibold text-ink">Rekomendasi untuk EIC</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($recLabels as $value => $label)
                        <x-radio-card name="recommendation" :value="$value" :label="$label" :checked="old('recommendation') === $value" />
                    @endforeach
                </div>
                @error('recommendation') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <x-textarea name="comments_to_eic" label="Komentar untuk EIC (opsional)" rows="3" maxlength="5000" :value="old('comments_to_eic')" />
            </div>
            @if ($errors->has('revision'))
                <x-alert type="error">{{ $errors->first('revision') }}</x-alert>
            @endif
            <div class="flex justify-end">
                <x-button type="submit" variant="gold"><span x-text="reReview === '1' ? 'Mulai ronde review baru' : 'Kirim ke EIC'"></span></x-button>
            </div>
        </form>
    </x-panel>
@endif
