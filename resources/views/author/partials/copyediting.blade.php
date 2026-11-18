{{-- author/partials/copyediting.blade.php -- Author memeriksa hasil sunting Copy Editor: unduh, lalu setuju atau minta perbaikan (sekali). --}}
@php
    $copyediting = $copyedit['copyediting'];
    $answered    = $copyediting->author_response !== null;
    $approved    = $copyediting->author_response === 'approved';
    $label       = 'text-[0.625rem] font-semibold uppercase tracking-wide text-muted';
@endphp
<x-panel class="mb-4 {{ $copyedit['canAnswer'] ? 'border-gold/50' : '' }}" icon="file-pen" title="Copyediting" :meta="'Dikirim '.\App\Support\Wita::format($copyediting->sent_to_author_at)">
    <div class="space-y-3 border-b border-line px-4 py-4 text-sm">
        @php $correctionVersion = \App\Models\SubmissionFile::COPYEDIT_CORRECTION_VERSION; @endphp
        <ul class="divide-y divide-line overflow-hidden rounded-lg border border-line-strong bg-white">
            @foreach ($copyedit['files'] as $file)
                @php $isCorrection = $file->version_number === $correctionVersion; @endphp
                <li><x-file-card :name="$file->file_name" :url="route('submissions.copyedit-files.download', [$submission, $file])"
                                 :caption="$isCorrection ? 'Copyediting · Perbaikan'.($copyediting->revision_sent_at ? ' · '.\App\Support\Wita::format($copyediting->revision_sent_at) : '') : 'Copyediting · Hasil sunting'" :size="$size($file->file_size ?? 0)" /></li>
            @endforeach
        </ul>
    </div>

    @if ($copyediting->copyeditor_notes || $errors->has('copyedit'))
        <div class="space-y-3 border-b border-line p-4 text-sm">
            @if ($copyediting->copyeditor_notes)
                <x-comment-card :name="$copyediting->copyeditor?->name ?? 'Copy Editor'" role="Copy Editor" tone="info" :at="$copyediting->sent_to_author_at ? \App\Support\Wita::format($copyediting->sent_to_author_at) : null">{{ $copyediting->copyeditor_notes }}</x-comment-card>
            @endif

            @if ($errors->has('copyedit'))
                <x-alert type="error">{{ $errors->first('copyedit') }}</x-alert>
            @endif
        </div>
    @endif

    @if ($copyedit['canAnswer'])
        <form method="POST" action="{{ route('submissions.copyedit.respond', $submission) }}" class="space-y-4 bg-sand/40 px-4 py-4"
              x-data="{ response: '{{ old('author_response') }}' }">
            @csrf
            <fieldset>
                <legend class="mb-1 text-sm font-semibold text-ink">Jawaban Anda</legend>
                <div class="flex flex-wrap gap-4 pb-2 text-sm">
                    <label class="flex items-center gap-1.5"><input type="radio" name="author_response" value="approved" x-model="response" class="text-gold focus:ring-gold/30"> Setuju dengan hasil sunting</label>
                    <label class="flex items-center gap-1.5"><input type="radio" name="author_response" value="changes_requested" x-model="response" class="text-gold focus:ring-gold/30"> Minta perbaikan</label>
                </div>
                @error('author_response')<p class="mt-1 text-sm font-medium text-bad">{{ $message }}</p>@enderror
            </fieldset>
            <x-textarea size="sm" name="author_response_notes" label="Catatan" rows="2" maxlength="5000" :value="old('author_response_notes')"
                        hint="Wajib diisi bila meminta perbaikan." />
            <div class="flex justify-end border-t border-line pt-4">
                <x-button type="submit" variant="gold" size="sm" x-bind:disabled="response === ''" data-confirm="Kirim jawaban? Jawaban tidak dapat diubah setelah dikirim.">Kirim jawaban</x-button>
            </div>
        </form>
    @elseif ($answered)
        <div class="px-4 py-4 text-sm">
            <x-comment-card :name="$submission->author->name" role="Author" tone="gold" :at="\App\Support\Wita::format($copyediting->author_responded_at)"><span class="block font-semibold {{ $approved ? 'text-ok' : 'text-warn' }}">{{ $approved ? 'Menyetujui hasil sunting' : 'Meminta perbaikan' }}</span>@if ($copyediting->author_response_notes){{ $copyediting->author_response_notes }}@endif</x-comment-card>
            <p class="mt-3 text-muted">
                @if ($copyediting->isCompleted())
                    Copyediting selesai. Naskah Anda masuk tahap produksi.
                @elseif (! $approved && $copyediting->revision_sent_at === null)
                    Copy Editor sedang memperbaiki hasil sunting sesuai permintaan Anda.
                @else
                    Menunggu Section Editor menutup copyediting.
                @endif
            </p>
        </div>
    @endif
</x-panel>
