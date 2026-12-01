{{-- author/wizard-upload.blade.php
     Langkah 2: Upload Submission. Satu naskah utama (wajib) + hingga 10 berkas pendukung. --}}
@php
    $size = \App\Support\FileSize::format(...);
    $max  = \App\Models\SubmissionFile::SUPPLEMENTARY_MAX_COUNT;
    $failedUpload = old('upload_kind', 'manuscript');
@endphp

<x-layouts.app title="Kirim Naskah" heading="Kirim Naskah">
    <x-wizard-stepper :current="2" :journal="$journal" />

    <x-panel title="Berkas naskah utama" subtitle="Wajib. DOCX, DOC, ODT, RTF, atau PDF, maksimal 20 MB.">
        <div class="px-5 pt-5">
            @include('author.partials.anonymity-guide', ['note' => 'Data penulis cukup diisi di panel Penulis pada langkah berikutnya, bukan di dalam berkas.'])
        </div>

        @if ($manuscript)
            <div class="px-5 pt-5">
                <x-file-row :name="$manuscript->file_name" :url="route('submissions.files.download', [$submission, $manuscript])" :meta="$size($manuscript->file_size ?? 0)" badge="Terunggah" />
            </div>
        @endif

        <form method="POST" action="{{ route('wizard.files.manuscript', $submission) }}" enctype="multipart/form-data" class="flex flex-wrap items-start gap-3 p-5">
            @csrf
            <input type="hidden" name="upload_kind" value="manuscript">
            <div class="min-w-0 flex-1 basis-64">
                <x-file-upload submit :max-size="20 * 1024 * 1024" name="file" id="file-manuscript" :show-error="$failedUpload === 'manuscript'" :label="$manuscript ? 'Ganti berkas naskah' : 'Pilih berkas naskah'" accept=".docx,.doc,.odt,.rtf,.pdf"
                              :hint="$manuscript ? 'Berkas lama dihapus saat berkas baru tersimpan.' : null" required />
            </div>
        </form>
    </x-panel>

    <x-panel class="mt-stack" title="Berkas pendukung" subtitle="Opsional, maksimal {{ $max }} berkas. Dokumen, tabel, presentasi, gambar, atau ZIP; maksimal 50 MB per berkas. Berkas pendukung tidak ditampilkan kepada reviewer kecuali diteruskan editor, jadi hapus juga identitas penulis dari berkas ini.">
        @if ($supplementary->isNotEmpty())
            <ul class="space-y-1.5 px-5 pt-5">
                @foreach ($supplementary as $file)
                    <li>
                        <x-file-row :name="$file->file_name" :url="route('submissions.files.download', [$submission, $file])" :meta="$size($file->file_size ?? 0)"
                                    :delete-action="route('wizard.files.destroy', [$submission, $file])" />
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($supplementary->count() < $max)
            <form method="POST" action="{{ route('wizard.files.supplementary', $submission) }}" enctype="multipart/form-data" class="flex flex-wrap items-start gap-3 p-5">
                @csrf
                <input type="hidden" name="upload_kind" value="supplementary">
                <div class="min-w-0 flex-1 basis-64">
                    <x-file-upload submit :max-size="50 * 1024 * 1024" name="file" id="file-supplementary" :show-error="$failedUpload === 'supplementary'" label="Tambah berkas pendukung" :accept="\App\Models\SubmissionFile::supplementaryAccept()" />
                </div>
            </form>
        @else
            <p class="border-t border-line px-5 py-4 text-sm text-muted">Batas {{ $max }} berkas pendukung tercapai. Hapus salah satu untuk menambah yang baru.</p>
        @endif
    </x-panel>

    <div class="mt-6 flex items-center justify-between">
        <x-button variant="outline" :href="route('wizard.requirements', $submission)">Back</x-button>
        @if ($manuscript)
            <x-button variant="gold" :href="route('wizard.metadata', $submission)">Save and Continue</x-button>
        @else
            <x-button variant="gold" disabled title="Unggah naskah utama terlebih dahulu">Save and Continue</x-button>
        @endif
    </div>
</x-layouts.app>
