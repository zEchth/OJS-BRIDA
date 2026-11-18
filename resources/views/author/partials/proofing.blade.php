{{-- author/partials/proofing.blade.php -- Author memeriksa galley final yang akan terbit: unduh, lalu setuju atau minta perbaikan (sekali). --}}
@php
    $galleyProof = $proof['proof'];
    $answered    = $galleyProof->response !== null;
    $approved    = $galleyProof->response === 'approved';
    $label       = 'text-[0.625rem] font-semibold uppercase tracking-wide text-muted';
@endphp
<x-panel class="mb-4 {{ $proof['canAnswer'] ? 'border-gold/50' : '' }}" icon="file-text" title="Pemeriksaan galley" :meta="'Dikirim '.\App\Support\Wita::format($galleyProof->sent_at)">
    <div class="space-y-3 border-b border-line px-4 py-4 text-sm">
        <ul class="divide-y divide-line overflow-hidden rounded-lg border border-line-strong bg-white">
            @foreach ($proof['files'] as $galley)
                <li><x-file-card :name="$galley->file_name" :url="route('submissions.proof-files.download', [$submission, $galley])"
                                 :caption="'Galley · '.$galley->label" :size="$size($galley->file_size ?? 0)" /></li>
            @endforeach
        </ul>

    </div>

    @if ($galleyProof->sent_notes || $errors->has('proof'))
        <div class="space-y-3 border-b border-line p-4 text-sm">
            @if ($galleyProof->sent_notes)
                <dl class="overflow-hidden rounded-lg border border-line">
                    <div class="space-y-1 px-4 py-2 text-sm"><dt class="font-semibold text-ink/70">Catatan editor</dt><dd class="whitespace-pre-line">{{ $galleyProof->sent_notes }}</dd></div>
                </dl>
            @endif

            @if ($errors->has('proof'))
                <x-alert type="error">{{ $errors->first('proof') }}</x-alert>
            @endif
        </div>
    @endif

    @if ($proof['canAnswer'])
        <form method="POST" action="{{ route('submissions.proof.respond', $submission) }}" class="space-y-4 bg-sand/40 px-4 py-4"
              x-data="{ response: '{{ old('proof_response') }}' }">
            @csrf
            <fieldset>
                <legend class="mb-1 text-sm font-semibold text-ink">Jawaban Anda</legend>
                <div class="flex flex-wrap gap-4 pb-2 text-sm">
                    <label class="flex items-center gap-1.5"><input type="radio" name="proof_response" value="approved" x-model="response" class="text-gold focus:ring-gold/30"> Setuju, tidak ada perbaikan</label>
                    <label class="flex items-center gap-1.5"><input type="radio" name="proof_response" value="changes_requested" x-model="response" class="text-gold focus:ring-gold/30"> Minta perbaikan</label>
                </div>
                @error('proof_response')<p class="mt-1 text-sm font-medium text-bad">{{ $message }}</p>@enderror
            </fieldset>
            <x-textarea size="sm" name="proof_response_notes" label="Catatan" rows="2" maxlength="5000" :value="old('proof_response_notes')"
                        hint="Wajib diisi bila meminta perbaikan." />
            <div class="flex justify-end border-t border-line pt-4">
                <x-button type="submit" variant="gold" size="sm" x-bind:disabled="response === ''" data-confirm="Kirim jawaban? Jawaban tidak dapat diubah setelah dikirim.">Kirim jawaban</x-button>
            </div>
        </form>
    @elseif ($answered)
        <div class="px-4 py-4 text-sm">
            <div class="space-y-1.5 rounded-md border border-line p-3">
                <p class="{{ $label }} flex flex-wrap items-baseline justify-between gap-x-3"><span>Jawaban Anda</span> <span class="font-normal normal-case tracking-normal">{{ \App\Support\Wita::format($galleyProof->responded_at) }}</span></p>
                <p class="font-semibold {{ $approved ? 'text-ok' : 'text-warn' }}">{{ $approved ? 'Anda menyetujui galley' : 'Anda meminta perbaikan' }}</p>
                @if ($galleyProof->response_notes)
                    <p class="whitespace-pre-line text-ink/80">{{ $galleyProof->response_notes }}</p>
                @endif
            </div>
            <p class="mt-3 text-muted">
                @if ($approved)
                    Galley disetujui. Artikel Anda menunggu dijadwalkan terbit.
                @elseif ($galleyProof->revised_at === null)
                    Section Editor sedang memperbaiki galley sesuai permintaan Anda.
                @else
                    Galley sudah diperbarui oleh Section Editor. Artikel Anda menunggu dijadwalkan terbit.
                @endif
            </p>
        </div>
    @endif
</x-panel>
