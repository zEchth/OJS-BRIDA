{{-- editorial/partials/reviewer-visibility.blade.php -- Penanda keterlihatan berkas bagi reviewer di daftar berkas naskah.
     Berkas pendukung yang diteruskan bisa disembunyikan lagi oleh Section Editor selama naskah dalam review.
     Di ponsel penanda turun ke baris sendiri agar nama berkas tidak terdesak (x-file-card pemanggil memakai flex-wrap).
     Param: $file, $journal, $submission, $canManage (opsional) --}}
@php $isSupplement = $file->file_type === \App\Models\SubmissionFile::TYPE_SUPPLEMENTARY; @endphp
@if (! $file->visible_to_reviewer || $isSupplement)
    <span class="order-last flex basis-full flex-wrap items-center justify-end gap-2 sm:order-none sm:basis-auto">
        @if (! $file->visible_to_reviewer)
            <x-badge tone="neutral">Tidak terlihat reviewer</x-badge>
        @else
            <x-badge tone="ok">Terlihat reviewer</x-badge>
            @if ($canManage ?? false)
                <form method="POST" action="{{ route('journal.editorial.assigned.files.hide', [$journal, $submission, $file]) }}"
                      data-confirm="Sembunyikan berkas ini dari reviewer? Berkas yang sudah diunduh reviewer tidak dapat ditarik, dan berkas tidak dapat ditampilkan lagi."
                      data-confirm-title="Sembunyikan berkas" data-confirm-ok="Ya, sembunyikan">
                    @csrf
                    <x-button type="submit" variant="outline" size="xs" aria-label="Sembunyikan {{ $file->file_name }} dari reviewer">Sembunyikan</x-button>
                </form>
            @endif
        @endif
    </span>
@endif
