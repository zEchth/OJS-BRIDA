{{-- reviewer/partials/attachments-panel.blade.php -- Lampiran review (unggah dan hapus). Dipasang di atas kartu kirim/ubah review. --}}
        <x-panel class="mb-6" icon="paperclip" title="Lampiran review" :subtitle="$review->status === 'completed' ? 'Menambah atau menghapus lampiran menyimpan versi baru review.' : 'Wajib minimal satu berkas sebelum review dapat dikirim. Maksimal '.$attachmentMax.' berkas.'">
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
                                    <x-button type="submit" variant="outline" size="sm">Hapus</x-button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($canAttach && $attachments->count() < $attachmentMax)
                <form method="POST" action="{{ route('journal.review.attachments.store', [$journal, $review]) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3 border-t border-line p-4">
                    @csrf
                    <div class="flex-1 basis-64"><x-file-field name="file" label="Tambah lampiran" size="sm" required /></div>
                    <x-button type="submit" variant="outline" size="sm">Unggah</x-button>
                </form>
            @endif
        </x-panel>
