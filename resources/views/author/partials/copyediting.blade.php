{{-- author/partials/copyediting.blade.php -- Author memeriksa hasil sunting Copy Editor: unduh, lalu setuju atau minta perbaikan (sekali). --}}
@php
    $copyediting = $copyedit['copyediting'];
    $answered    = $copyediting->author_response !== null;
    $approved    = $copyediting->author_response === 'approved';
    $label       = 'text-[0.625rem] font-semibold uppercase tracking-wide text-muted';
@endphp
<x-panel class="mb-4 {{ $copyedit['canAnswer'] ? 'border-gold/50' : '' }}" icon="file-pen" title="Copyediting" :meta="'Dikirim '.\App\Support\Wita::format($copyediting->sent_to_author_at)">
    <div class="space-y-3 border-b border-line px-4 py-4 text-xs">
        @php $correctionVersion = \App\Models\SubmissionFile::COPYEDIT_CORRECTION_VERSION; @endphp
        @foreach ([
            ['Hasil sunting', null, $copyedit['files']->where('version_number', '!=', $correctionVersion)],
            ['Perbaikan dari Copy Editor', $copyediting->revision_sent_at ? \App\Support\Wita::format($copyediting->revision_sent_at) : null, $copyedit['files']->where('version_number', $correctionVersion)],
        ] as [$heading, $headingDate, $group])
            @if ($group->isNotEmpty())
                <div @class(['pt-3' => $loop->iteration > 1])>
                    @if ($copyedit['files']->where('version_number', $correctionVersion)->isNotEmpty())
                        <p class="{{ $label }} mb-1.5 flex flex-wrap items-baseline justify-between gap-x-3"><span>{{ $heading }}</span>@if ($headingDate) <span class="font-normal normal-case tracking-normal">{{ $headingDate }}</span>@endif</p>
                    @endif
                    <ul class="space-y-1.5">
                        @foreach ($group as $file)
                            <li><x-file-card :name="$file->file_name" :url="route('submissions.copyedit-files.download', [$submission, $file])"
                                             :caption="$file->version_number === $correctionVersion ? 'Copyediting · Perbaikan' : 'Copyediting · Hasil sunting'" :size="$size($file->file_size ?? 0)" /></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach

    </div>

    @if ($copyediting->copyeditor_notes || $errors->has('copyedit'))
        <div class="space-y-3 border-b border-line px-4 py-4 text-xs">
            @if ($copyediting->copyeditor_notes)
                <div>
                    <p class="{{ $label }}">Catatan Copy Editor</p>
                    <p class="whitespace-pre-line text-ink/80">{{ $copyediting->copyeditor_notes }}</p>
                </div>
            @endif

            @if ($errors->has('copyedit'))
                <x-alert type="error">{{ $errors->first('copyedit') }}</x-alert>
            @endif
        </div>
    @endif

    @if ($copyedit['canAnswer'])
        <form method="POST" action="{{ route('submissions.copyedit.respond', $submission) }}" class="space-y-1.5 bg-sand/40 px-4 py-4"
              x-data="{ response: '{{ old('author_response') }}' }">
            @csrf
            <fieldset>
                <legend class="mb-1 text-xs font-semibold text-ink">Jawaban Anda</legend>
                <div class="flex flex-wrap gap-4 text-xs">
                    <label class="flex items-center gap-1.5"><input type="radio" name="author_response" value="approved" x-model="response" class="text-gold focus:ring-gold/30"> Setuju dengan hasil sunting</label>
                    <label class="flex items-center gap-1.5"><input type="radio" name="author_response" value="changes_requested" x-model="response" class="text-gold focus:ring-gold/30"> Minta perbaikan</label>
                </div>
                @error('author_response')<p class="mt-1 text-xs font-medium text-bad">{{ $message }}</p>@enderror
            </fieldset>
            <x-textarea size="sm" name="author_response_notes" label="Catatan" rows="2" maxlength="5000" :value="old('author_response_notes')"
                        hint="Wajib diisi bila meminta perbaikan." />
            <x-button type="submit" variant="gold" size="sm" x-bind:disabled="response === ''" data-confirm="Kirim jawaban? Jawaban tidak dapat diubah setelah dikirim.">Kirim jawaban</x-button>
        </form>
    @elseif ($answered)
        <div class="px-4 py-4 text-xs">
            <div class="space-y-1.5 rounded-md border border-line p-3">
                <p class="{{ $label }} flex flex-wrap items-baseline justify-between gap-x-3"><span>Jawaban Anda</span> <span class="font-normal normal-case tracking-normal">{{ \App\Support\Wita::format($copyediting->author_responded_at) }}</span></p>
                <p class="font-semibold {{ $approved ? 'text-ok' : 'text-warn' }}">{{ $approved ? 'Anda menyetujui hasil sunting' : 'Anda meminta perbaikan' }}</p>
                @if ($copyediting->author_response_notes)
                    <p class="whitespace-pre-line text-ink/80">{{ $copyediting->author_response_notes }}</p>
                @endif
            </div>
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
