{{-- reviewer/partials/attachments-list.blade.php -- Daftar lampiran review dan form unggah (tanpa pembungkus). Param: $review, $attachments, $canAttach, $attachmentMax, $journal --}}
@php $isLastSent = $review->status === 'completed' && $attachments->count() <= 1; @endphp
@if ($errors->has('file'))
    <x-alert type="error" class="m-4">{{ $errors->first('file') }}</x-alert>
@endif

@if ($attachments->isEmpty())
    <p class="px-4 py-3 text-xs text-muted">Belum ada lampiran.</p>
@else
    <div class="p-4"><ul class="divide-y divide-line overflow-hidden rounded-lg border border-line-strong bg-white">
        @foreach ($attachments as $attachment)
            <li>
                <x-file-card :name="$attachment->file_name" :url="route('journal.review.attachments.download', [$journal, $review, $attachment])"
                             caption="Lampiran review" :size="\App\Support\FileSize::format($attachment->file_size)"
                             :delete-action="$canAttach ? route('journal.review.attachments.destroy', [$journal, $review, $attachment]) : null"
                             confirm="Hapus lampiran ini?" :delete-disabled="$isLastSent"
                             :delete-title="$isLastSent ? 'Review terkirim harus tetap punya satu lampiran. Unggah pengganti dahulu.' : 'Hapus lampiran'" />
            </li>
        @endforeach
    </ul></div>
@endif

@if ($canAttach && $attachments->count() < $attachmentMax)
    <form method="POST" action="{{ route('journal.review.attachments.store', [$journal, $review]) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-2 border-t border-line px-4 py-3">
        @csrf
        <div class="flex-1 basis-64"><x-file-upload submit :max-size="\App\Models\SubmissionFile::SUPPLEMENTARY_MAX_KB * 1024" :accept="\App\Models\SubmissionFile::supplementaryAccept()" name="file" label="Tambah lampiran" size="sm" zone-class="py-6!"
                                                     hint="Maksimal 50 MB per berkas: dokumen, tabel, presentasi, gambar, atau ZIP. Video tidak diterima; cantumkan tautannya di komentar." required /></div>
    </form>
@endif
