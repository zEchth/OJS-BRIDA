{{-- author/wizard-upload.blade.php
     Langkah 2: Upload Submission. Satu naskah utama (wajib) + hingga 10 berkas pendukung. --}}
@php
    $size = fn ($bytes) => $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.').' MB' : number_format(max($bytes, 1024) / 1024, 0, ',', '.').' KB';
    $max  = \App\Models\SubmissionFile::SUPPLEMENTARY_MAX_COUNT;
@endphp

<x-layouts.app title="Kirim Naskah" heading="Kirim Naskah">
    <x-wizard-stepper :current="2" :journal="$journal" />

    <x-panel title="Berkas naskah utama" subtitle="Wajib. DOCX, DOC, ODT, RTF, atau PDF, maksimal 20 MB. Pastikan identitas penulis tidak tercantum di dalam berkas bila jurnal memakai double-blind.">
        @if ($manuscript)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4 text-sm">
                <span>
                    <a href="{{ route('submissions.files.download', [$submission, $manuscript]) }}" class="font-semibold text-ink underline decoration-gold underline-offset-2">{{ $manuscript->file_name }}</a>
                    <span class="block text-xs text-muted">{{ $size($manuscript->file_size ?? 0) }}</span>
                </span>
                <x-badge tone="ok">Terunggah</x-badge>
            </div>
        @endif

        <form method="POST" action="{{ route('wizard.files.manuscript', $submission) }}" enctype="multipart/form-data" class="flex flex-wrap items-start gap-3 p-5">
            @csrf
            <div class="min-w-0 flex-1 basis-64">
                <x-file-field name="file" :label="$manuscript ? 'Ganti berkas naskah' : 'Pilih berkas naskah'" accept=".docx,.doc,.odt,.rtf,.pdf"
                              :hint="$manuscript ? 'Berkas lama dihapus saat berkas baru tersimpan.' : null" required />
            </div>
            <x-button type="submit" variant="gold" size="sm" class="sm:mt-[1.625rem]">{{ $manuscript ? 'Ganti berkas' : 'Unggah naskah' }}</x-button>
        </form>
    </x-panel>

    <x-panel class="mt-6" title="Berkas pendukung" subtitle="Opsional, maksimal {{ $max }} berkas. Dokumen, tabel, presentasi, gambar, atau ZIP; maksimal 50 MB per berkas. Berkas pendukung tidak ditampilkan kepada reviewer kecuali diizinkan editor.">
        @if ($supplementary->isNotEmpty())
            <ul class="divide-y divide-line">
                @foreach ($supplementary as $file)
                    <li class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                        <span class="min-w-0">
                            <a href="{{ route('submissions.files.download', [$submission, $file]) }}" class="block truncate font-semibold text-ink underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                            <span class="block text-xs text-muted">{{ $size($file->file_size ?? 0) }}</span>
                        </span>
                        <form method="POST" action="{{ route('wizard.files.destroy', [$submission, $file]) }}" data-confirm="Hapus berkas ini?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-bad hover:underline">Hapus</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($supplementary->count() < $max)
            <form method="POST" action="{{ route('wizard.files.supplementary', $submission) }}" enctype="multipart/form-data" class="flex flex-wrap items-start gap-3 {{ $supplementary->isNotEmpty() ? 'border-t border-line' : '' }} p-5">
                @csrf
                <div class="min-w-0 flex-1 basis-64">
                    <x-file-field name="file" label="Tambah berkas pendukung" />
                </div>
                <x-button type="submit" variant="outline" size="sm" class="sm:mt-[1.625rem]">Tambah berkas</x-button>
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
