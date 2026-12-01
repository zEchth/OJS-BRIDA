{{-- author/partials/fix-panel.blade.php -- Naskah dikembalikan EIC pada screening: catatan editor, ganti berkas, lalu kirim
     ulang. Hanya berkas yang bisa diubah. Param: $submission, $fix (note, manuscript, supplements, changed) --}}
@php
    $size         = \App\Support\FileSize::format(...);
    $max          = \App\Models\SubmissionFile::SUPPLEMENTARY_MAX_COUNT;
    $failedUpload = old('upload_kind', 'manuscript');
@endphp
<x-panel class="mb-stack" icon="file-pen" title="Perbaiki berkas lalu kirim ulang" subtitle="Editor mengembalikan naskah ini. Judul, abstrak, dan penulis tidak perlu diisi ulang.">
    <div class="space-y-3 border-b border-line p-panel-dense">
        <div class="rounded-lg border border-line-strong bg-white px-4 py-3">
            <h3 class="text-sm font-bold text-ink">Catatan editor</h3>
            <p class="mt-1 whitespace-pre-line text-sm text-ink">{{ $fix['note'] }}</p>
        </div>
        @include('author.partials.anonymity-guide')
        @if ($errors->has('fix'))
            <x-alert type="error">{{ $errors->first('fix') }}</x-alert>
        @endif
    </div>

    <div class="border-b border-line">
        @if ($fix['manuscript'])
            <div class="px-4 pt-4">
                <x-file-row :name="$fix['manuscript']->file_name" :url="route('submissions.files.download', [$submission, $fix['manuscript']])" :meta="'Naskah utama · '.$size($fix['manuscript']->file_size ?? 0)" />
            </div>
        @endif
        <form method="POST" action="{{ route('submissions.fix.manuscript', $submission) }}" enctype="multipart/form-data" class="p-panel-dense">
            @csrf
            <input type="hidden" name="upload_kind" value="manuscript">
            <x-file-upload submit :max-size="20 * 1024 * 1024" name="file" id="fix-manuscript" :show-error="$failedUpload === 'manuscript'" label="Ganti naskah utama" accept=".docx,.doc,.odt,.rtf,.pdf" hint="DOCX, DOC, ODT, RTF, atau PDF, maksimal 20 MB. Berkas lama dihapus saat berkas baru tersimpan." />
        </form>
    </div>

    <div class="border-b border-line">
        @if ($fix['supplements']->isNotEmpty())
            <ul class="space-y-1.5 px-4 pt-4">
                @foreach ($fix['supplements'] as $file)
                    <li>
                        <x-file-row :name="$file->file_name" :url="route('submissions.files.download', [$submission, $file])" :meta="'Berkas pendukung · '.$size($file->file_size ?? 0)"
                                    :delete-action="route('submissions.fix.files.destroy', [$submission, $file])" />
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($fix['supplements']->count() < $max)
            <form method="POST" action="{{ route('submissions.fix.supplementary', $submission) }}" enctype="multipart/form-data" class="p-panel-dense">
                @csrf
                <input type="hidden" name="upload_kind" value="supplementary">
                <x-file-upload submit :max-size="50 * 1024 * 1024" name="file" id="fix-supplementary" :show-error="$failedUpload === 'supplementary'" label="Tambah berkas pendukung (opsional)" :accept="\App\Models\SubmissionFile::supplementaryAccept()" />
            </form>
        @endif
    </div>

    <form method="POST" action="{{ route('submissions.fix.resubmit', $submission) }}" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
          data-confirm="Kirim ulang naskah ini? Berkas tidak dapat diubah selama editor memeriksanya." data-confirm-title="Kirim ulang naskah" data-confirm-ok="Ya, kirim ulang" data-confirm-tone="gold">
        @csrf
        <div>
            <p class="text-xs text-muted">{{ $fix['changed'] ? 'Perubahan berkas sudah tersimpan. Periksa sekali lagi, lalu kirim ulang.' : 'Tombol Kirim ulang aktif setelah ada berkas yang diganti, ditambah, atau dihapus.' }}</p>
            @error('resubmit') <p class="mt-1 text-xs font-medium text-bad">{{ $message }}</p> @enderror
        </div>
        <x-button type="submit" variant="gold" :disabled="! $fix['changed']">Kirim ulang</x-button>
    </form>
</x-panel>
