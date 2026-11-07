{{-- author/partials/copyediting.blade.php -- Author memeriksa hasil sunting Copy Editor: unduh, lalu setuju atau minta perbaikan (sekali). --}}
@php
    $copyediting = $copyedit['copyediting'];
    $answered    = $copyediting->author_response !== null;
    $approved    = $copyediting->author_response === 'approved';
    $label       = 'text-[10px] font-semibold uppercase tracking-wide text-muted';
@endphp
<x-panel class="mb-4 {{ $copyedit['canAnswer'] ? 'border-gold/50' : '' }}" icon="file-pen" title="Copyediting" subtitle="Periksa hasil sunting Copy Editor, lalu setujui atau minta perbaikan. Jawaban hanya bisa diberikan satu kali.">
    <div class="space-y-2 px-4 py-3 text-xs">
        <p class="text-muted">Dikirim {{ \App\Support\Wita::format($copyediting->sent_to_author_at) }}</p>

        @if ($copyedit['files']->isNotEmpty())
            <ul class="divide-y divide-line rounded-md border border-line">
                @foreach ($copyedit['files'] as $file)
                    <li class="flex items-center justify-between gap-3 px-3 py-1.5">
                        <a href="{{ route('submissions.copyedit-files.download', [$submission, $file]) }}" class="min-w-0 truncate font-semibold text-ink underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                        <span class="shrink-0 text-muted">{{ $size($file->file_size ?? 0) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($copyediting->copyeditor_notes)
            <div class="rounded-md bg-sand/70 px-2.5 py-1.5">
                <p class="{{ $label }}">Catatan Copy Editor</p>
                <p class="whitespace-pre-line text-ink/80">{{ $copyediting->copyeditor_notes }}</p>
            </div>
        @endif

        @if ($errors->has('copyedit'))
            <x-alert type="error">{{ $errors->first('copyedit') }}</x-alert>
        @endif
    </div>

    @if ($copyedit['canAnswer'])
        <form method="POST" action="{{ route('submissions.copyedit.respond', $submission) }}" class="space-y-2 border-t border-line bg-sand/40 px-4 py-3"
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
                        hint="Wajib diisi bila meminta perbaikan; jelaskan bagian yang perlu diperbaiki." />
            <x-button type="submit" variant="gold" size="sm" x-bind:disabled="response === ''" data-confirm="Kirim jawaban? Jawaban tidak dapat diubah setelah dikirim.">Kirim jawaban</x-button>
        </form>
    @elseif ($answered)
        <div class="border-t border-line px-4 py-3 text-xs">
            <p class="{{ $label }}">Jawaban Anda · {{ \App\Support\Wita::format($copyediting->author_responded_at) }}</p>
            <p class="mt-0.5 text-sm font-semibold {{ $approved ? 'text-ok' : 'text-warn' }}">{{ $approved ? 'Anda menyetujui hasil sunting' : 'Anda meminta perbaikan' }}</p>
            @if ($copyediting->author_response_notes)
                <p class="mt-1 whitespace-pre-line text-ink/80">{{ $copyediting->author_response_notes }}</p>
            @endif
        </div>
    @endif
</x-panel>
