{{-- reviewer/partials/attachments-list.blade.php -- Daftar lampiran review dan form unggah (tanpa pembungkus). Param: $review, $attachments, $canAttach, $attachmentMax, $journal --}}
@php $isLastSent = $review->status === 'completed' && $attachments->count() <= 1; @endphp
@if ($errors->has('file'))
    <x-alert type="error" class="m-4">{{ $errors->first('file') }}</x-alert>
@endif

@if ($attachments->isEmpty())
    <p class="px-4 py-3 text-xs text-muted">Belum ada lampiran.</p>
@else
    <ul class="divide-y divide-line">
        @foreach ($attachments as $attachment)
            <li class="flex items-center justify-between gap-4 px-4 py-2 text-xs">
                <a href="{{ route('journal.review.attachments.download', [$journal, $review, $attachment]) }}" class="min-w-0 truncate font-semibold text-ink underline decoration-gold underline-offset-2">{{ $attachment->file_name }}</a>
                @if ($canAttach)
                    <form method="POST" action="{{ route('journal.review.attachments.destroy', [$journal, $review, $attachment]) }}" data-confirm="Hapus lampiran ini?">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="outline" size="icon" :disabled="$isLastSent" :title="$isLastSent ? 'Review terkirim harus tetap punya satu lampiran. Unggah pengganti dahulu.' : 'Hapus lampiran'" aria-label="Hapus lampiran {{ $attachment->file_name }}"><x-icon name="trash" class="h-4 w-4 text-bad" /></x-button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
@endif

@if ($canAttach && $attachments->count() < $attachmentMax)
    <form method="POST" action="{{ route('journal.review.attachments.store', [$journal, $review]) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-2 border-t border-line px-4 py-3">
        @csrf
        <div class="flex-1 basis-64"><x-file-field name="file" label="Tambah lampiran" size="sm" required /></div>
        <x-button type="submit" variant="outline" size="xs" class="py-1.5!">Unggah</x-button>
    </form>
@endif
