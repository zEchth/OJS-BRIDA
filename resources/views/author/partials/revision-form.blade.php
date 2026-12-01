{{-- author/partials/revision-form.blade.php -- Author menyiapkan dan mengirim revisi (naskah revisi, berkas pendukung, balasan ke reviewer). --}}
@php
    $manuscriptFile = $activeRevision->files->firstWhere('file_type', \App\Models\SubmissionFile::TYPE_MANUSCRIPT);
    $trackedFile    = $activeRevision->files->firstWhere('file_type', \App\Models\SubmissionFile::TYPE_TRACKED_CHANGES);
    $supplementary  = $activeRevision->files->where('file_type', \App\Models\SubmissionFile::TYPE_SUPPLEMENTARY);
    $max            = \App\Models\SubmissionFile::SUPPLEMENTARY_MAX_COUNT;
    $failedUpload   = old('upload_kind', 'manuscript');
    $size = \App\Support\FileSize::format(...);
@endphp
<x-panel class="mb-stack" icon="file-pen" title="Berkas revisi" subtitle="Unggah naskah revisi lebih dulu, lalu kirim revisi lewat kartu di bawah. Revisi yang sudah dikirim tidak dapat diubah.">
    <div class="border-b border-line px-panel-dense py-2 text-xs">
        <span class="font-semibold text-ink">Revisi ke-{{ $activeRevision->revision_number }}</span>
        @if ($activeRevision->due_date)
            <span class="ml-2 text-muted">Tenggat {{ $activeRevision->due_date->translatedFormat('j F Y') }}</span> <x-due-badge :at="$activeRevision->due_date" urgent-only />
        @endif
    </div>

    @if ($errors->has('revision'))
        <x-alert type="error" class="m-5">{{ $errors->first('revision') }}</x-alert>
    @endif

    <div class="border-b border-line p-panel-dense">
        @include('author.partials.anonymity-guide')
    </div>

    <div class="border-b border-line">
        @if ($manuscriptFile)
            <div class="px-4 pt-4">
                <x-file-row :name="$manuscriptFile->file_name" :url="route('submissions.files.download', [$submission, $manuscriptFile])" :meta="'Naskah revisi · '.$size($manuscriptFile->file_size ?? 0)" badge="Terunggah" />
            </div>
        @endif
        <form method="POST" action="{{ route('revision.files.store', [$submission, 'manuscript']) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3 p-panel-dense">
            @csrf
            <input type="hidden" name="upload_kind" value="manuscript">
            <div class="flex-1 basis-64"><x-file-upload submit :max-size="20 * 1024 * 1024" name="file" id="file-manuscript" :show-error="$failedUpload === 'manuscript'" :label="$manuscriptFile ? 'Ganti naskah revisi' : 'Naskah revisi (wajib)'" accept=".docx,.doc,.odt,.rtf,.pdf" /></div>
        <p class="w-full text-2xs text-muted">DOCX, DOC, ODT, RTF, atau PDF, maksimal 20 MB.</p>
        </form>
    </div>

    <div class="border-b border-line">
        @if ($trackedFile)
            <div class="px-4 pt-4">
                <x-file-row :name="$trackedFile->file_name" :url="route('submissions.files.download', [$submission, $trackedFile])" :meta="'Naskah dengan tanda perubahan · '.$size($trackedFile->file_size ?? 0)"
                            :delete-action="route('revision.files.destroy', [$submission, $trackedFile])" />
            </div>
        @endif
        <form method="POST" action="{{ route('revision.files.store', [$submission, 'tracked_changes']) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3 p-panel-dense">
            @csrf
            <input type="hidden" name="upload_kind" value="tracked_changes">
            <div class="flex-1 basis-64"><x-file-upload submit :max-size="20 * 1024 * 1024" name="file" id="file-tracked-changes" :show-error="$failedUpload === 'tracked_changes'" :label="$trackedFile ? 'Ganti naskah dengan tanda perubahan' : 'Naskah dengan tanda perubahan (opsional)'" accept=".docx,.doc,.odt,.rtf,.pdf" /></div>
        <p class="w-full text-2xs text-muted">Versi naskah revisi dengan perubahan yang ditandai, agar editor dan reviewer mudah melihat yang berubah. Sebaiknya tandai dengan <span class="font-semibold text-ink">sorotan warna</span>: Track Changes dan komentar Word dapat menyimpan nama Anda dan terlihat oleh reviewer. Naskah revisi di atas tetap versi bersih.</p>
        </form>
    </div>

    <div class="border-b border-line">
        @if ($supplementary->isNotEmpty())
            <ul class="space-y-1.5 px-4 pt-4">
                @foreach ($supplementary as $file)
                    <li>
                        <x-file-row :name="$file->file_name" :url="route('submissions.files.download', [$submission, $file])" :meta="$size($file->file_size ?? 0)"
                                    :delete-action="route('revision.files.destroy', [$submission, $file])" />
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($supplementary->count() < $max)
            <form method="POST" action="{{ route('revision.files.store', [$submission, 'supplementary']) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3 p-panel-dense">
                @csrf
                <input type="hidden" name="upload_kind" value="supplementary">
                <div class="flex-1 basis-64"><x-file-upload submit :max-size="50 * 1024 * 1024" name="file" id="file-supplementary" :show-error="$failedUpload === 'supplementary'" label="Berkas pendukung (opsional)" :accept="\App\Models\SubmissionFile::supplementaryAccept()" /></div>
            <p class="w-full text-2xs text-muted">Maksimal {{ $max }} berkas, 50 MB per berkas. Editor dapat meneruskannya ke reviewer, jadi hapus juga identitas penulis dari berkas ini.</p>
        </form>
        @endif
    </div>
</x-panel>

<div class="mb-6" x-data="{ open: {{ $errors->has('author_response') || old('author_response') !== null ? 'true' : 'false' }} }" x-on:keydown.escape.window="open = false">
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gold/50 bg-white px-4 py-3 shadow-card">
        <div>
            <h3 class="text-sm font-bold tracking-tight text-ink">Kirim revisi</h3>
            <p class="mt-0.5 text-2xs text-muted">
                {{ $manuscriptFile ? 'Naskah revisi sudah terunggah. Jelaskan perubahan Anda lalu kirim.' : 'Unggah naskah revisi terlebih dahulu sebelum mengirim.' }}
                @if ($supplementary->isNotEmpty()) {{ $supplementary->count() }} berkas pendukung terlampir. @endif
            </p>
        </div>
        <x-button type="button" variant="gold" size="sm" :disabled="! $manuscriptFile" x-on:click="open = true">Kirim revisi</x-button>
    </div>

    @if ($manuscriptFile)
        <div x-show="open" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="revision-modal-title">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="open" x-transition.opacity.duration.150ms x-on:click="open = false" aria-hidden="true"></div>

            <form method="POST" action="{{ route('revision.submit', $submission) }}"
                  data-confirm="Kirim revisi? Revisi tidak dapat diubah setelah dikirim."
                  x-show="open" x-transition.duration.150ms
                  class="relative flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-xl border border-line-strong bg-white shadow-pop">
                @csrf

                <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                    <h2 id="revision-modal-title" class="text-sm font-bold tracking-tight text-ink">Kirim revisi ke-{{ $activeRevision->revision_number }}</h2>
                    <button type="button" class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-ink" x-on:click="open = false" aria-label="Tutup"><x-icon name="x" class="h-5 w-5" /></button>
                </header>

                <div class="space-y-4 overflow-y-auto px-5 py-4 text-sm">
                    <p class="flex items-center gap-1.5 text-xs text-muted"><x-icon name="paperclip" class="h-3.5 w-3.5 shrink-0" /> {{ $manuscriptFile->file_name }}{{ $trackedFile ? ', versi tanda perubahan' : '' }}{{ $supplementary->isNotEmpty() ? ' dan '.$supplementary->count().' berkas pendukung' : '' }}</p>
                    <x-textarea name="author_response" label="Balasan untuk reviewer" required rows="7" maxlength="5000" :value="old('author_response')"
                                hint="Jelaskan tanggapan Anda atas setiap masukan dan perubahan yang dibuat. Jangan menulis nama, afiliasi, atau tanda tangan; balasan ini dibaca reviewer." />
                </div>

                <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
                    <x-button type="button" variant="outline" size="sm" x-on:click="open = false">Batal</x-button>
                    <x-button type="submit" variant="gold" size="sm">Kirim revisi</x-button>
                </footer>
            </form>
        </div>
    @endif
</div>
