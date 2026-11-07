{{-- author/partials/revision-form.blade.php -- Author menyiapkan dan mengirim revisi (naskah revisi, berkas pendukung, balasan ke reviewer). --}}
@php
    $manuscriptFile = $activeRevision->files->firstWhere('file_type', \App\Models\SubmissionFile::TYPE_MANUSCRIPT);
    $supplementary  = $activeRevision->files->where('file_type', \App\Models\SubmissionFile::TYPE_SUPPLEMENTARY);
    $max            = \App\Models\SubmissionFile::SUPPLEMENTARY_MAX_COUNT;
@endphp
<x-panel class="mb-6" title="Kirim revisi" subtitle="Unggah naskah revisi dan jelaskan perubahan yang Anda buat. Revisi yang sudah dikirim tidak dapat diubah.">
    <div class="border-b border-line px-5 py-4 text-sm">
        <span class="font-semibold text-ink">Revisi ke-{{ $activeRevision->revision_number }}</span>
        @if ($activeRevision->due_date)
            <span class="ml-2 text-muted">Tenggat {{ $activeRevision->due_date->translatedFormat('j F Y') }}</span> <x-due-badge :at="$activeRevision->due_date" />
        @endif
    </div>

    @if ($errors->has('revision'))
        <x-alert type="error" class="m-5">{{ $errors->first('revision') }}</x-alert>
    @endif

    <div class="border-b border-line">
        @if ($manuscriptFile)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4 text-sm">
                <span>
                    <a href="{{ route('submissions.files.download', [$submission, $manuscriptFile]) }}" class="font-semibold text-ink underline decoration-gold underline-offset-2">{{ $manuscriptFile->file_name }}</a>
                    <span class="block text-xs text-muted">Naskah revisi</span>
                </span>
                <x-badge tone="ok">Terunggah</x-badge>
            </div>
        @endif
        <form method="POST" action="{{ route('revision.files.store', [$submission, 'manuscript']) }}" enctype="multipart/form-data" class="space-y-4 p-5">
            @csrf
            <x-file-field name="file" :label="$manuscriptFile ? 'Ganti naskah revisi' : 'Naskah revisi (wajib)'" accept=".docx,.doc,.odt,.rtf,.pdf"
                          hint="DOCX, DOC, ODT, RTF, atau PDF, maksimal 20 MB. Jangan mencantumkan identitas penulis di dalam berkas." />
            <x-button type="submit" variant="outline" size="sm">{{ $manuscriptFile ? 'Ganti berkas' : 'Unggah naskah revisi' }}</x-button>
        </form>
    </div>

    <div class="border-b border-line">
        @if ($supplementary->isNotEmpty())
            <ul class="divide-y divide-line">
                @foreach ($supplementary as $file)
                    <li class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                        <a href="{{ route('submissions.files.download', [$submission, $file]) }}" class="block min-w-0 truncate font-semibold text-ink underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                        <form method="POST" action="{{ route('revision.files.destroy', [$submission, $file]) }}" data-confirm="Hapus berkas ini?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-bad hover:underline">Hapus</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($supplementary->count() < $max)
            <form method="POST" action="{{ route('revision.files.store', [$submission, 'supplementary']) }}" enctype="multipart/form-data" class="space-y-4 {{ $supplementary->isNotEmpty() ? 'border-t border-line' : '' }} p-5">
                @csrf
                <x-file-field name="file" label="Berkas pendukung (opsional)" hint="Maksimal {{ $max }} berkas, 50 MB per berkas." />
                <x-button type="submit" variant="outline" size="sm">Tambah berkas</x-button>
            </form>
        @endif
    </div>

    <form method="POST" action="{{ route('revision.submit', $submission) }}"
          data-confirm="Kirim revisi? Revisi tidak dapat diubah setelah dikirim." class="space-y-4 p-5">
        @csrf
        <x-textarea name="author_response" label="Balasan untuk reviewer" required rows="6" maxlength="5000" :value="old('author_response')"
                    hint="Jelaskan tanggapan Anda atas setiap masukan dan perubahan yang dibuat." />
        @unless ($manuscriptFile)
            <p class="text-xs text-muted">Unggah naskah revisi terlebih dahulu sebelum mengirim.</p>
        @endunless
        <div class="flex justify-end">
            <x-button type="submit" variant="gold" :disabled="! $manuscriptFile">Kirim revisi</x-button>
        </div>
    </form>
</x-panel>
