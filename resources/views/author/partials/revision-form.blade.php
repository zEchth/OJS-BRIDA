{{-- author/partials/revision-form.blade.php -- Author menyiapkan dan mengirim revisi (naskah revisi, berkas pendukung, balasan ke reviewer). --}}
@php
    $manuscriptFile = $activeRevision->files->firstWhere('file_type', \App\Models\SubmissionFile::TYPE_MANUSCRIPT);
    $trackedFile    = $activeRevision->files->firstWhere('file_type', \App\Models\SubmissionFile::TYPE_TRACKED_CHANGES);
    $supplementary  = $activeRevision->files->where('file_type', \App\Models\SubmissionFile::TYPE_SUPPLEMENTARY);
    $max            = \App\Models\SubmissionFile::SUPPLEMENTARY_MAX_COUNT;
@endphp
<x-panel class="mb-4" icon="file-pen" title="Berkas revisi" subtitle="Unggah naskah revisi lebih dulu, lalu kirim revisi lewat kartu di bawah. Revisi yang sudah dikirim tidak dapat diubah.">
    <div class="border-b border-line px-4 py-2 text-xs">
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
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-2 text-xs">
                <span>
                    <a href="{{ route('submissions.files.download', [$submission, $manuscriptFile]) }}" class="font-semibold text-ink underline decoration-gold underline-offset-2">{{ $manuscriptFile->file_name }}</a>
                    <span class="block text-[0.6875rem] text-muted">Naskah revisi</span>
                </span>
                <x-badge tone="ok">Terunggah</x-badge>
            </div>
        @endif
        <form method="POST" action="{{ route('revision.files.store', [$submission, 'manuscript']) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3 p-4">
            @csrf
            <div class="flex-1 basis-64"><x-file-field name="file" :label="$manuscriptFile ? 'Ganti naskah revisi' : 'Naskah revisi (wajib)'" accept=".docx,.doc,.odt,.rtf,.pdf" /></div>
            <x-button type="submit" variant="outline" size="sm">{{ $manuscriptFile ? 'Ganti berkas' : 'Unggah naskah revisi' }}</x-button>
        <p class="w-full text-[0.6875rem] text-muted">DOCX, DOC, ODT, RTF, atau PDF, maksimal 20 MB. Jangan mencantumkan identitas penulis di dalam berkas.</p>
        </form>
    </div>

    <div class="border-b border-line">
        @if ($trackedFile)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-2 text-xs">
                <span>
                    <a href="{{ route('submissions.files.download', [$submission, $trackedFile]) }}" class="font-semibold text-ink underline decoration-gold underline-offset-2">{{ $trackedFile->file_name }}</a>
                    <span class="block text-[0.6875rem] text-muted">Naskah dengan tanda perubahan</span>
                </span>
                <form method="POST" action="{{ route('revision.files.destroy', [$submission, $trackedFile]) }}" data-confirm="Hapus berkas ini?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-xs font-semibold text-bad hover:underline">Hapus</button>
                </form>
            </div>
        @endif
        <form method="POST" action="{{ route('revision.files.store', [$submission, 'tracked_changes']) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3 p-4">
            @csrf
            <div class="flex-1 basis-64"><x-file-field name="file" :label="$trackedFile ? 'Ganti naskah dengan tanda perubahan' : 'Naskah dengan tanda perubahan (opsional)'" accept=".docx,.doc,.odt,.rtf,.pdf" /></div>
            <x-button type="submit" variant="outline" size="sm">{{ $trackedFile ? 'Ganti berkas' : 'Unggah' }}</x-button>
        <p class="w-full text-[0.6875rem] text-muted">Versi naskah revisi dengan Track Changes atau sorotan, agar editor dan reviewer mudah melihat yang berubah. Naskah revisi di atas tetap versi bersih.</p>
        </form>
    </div>

    <div class="border-b border-line">
        @if ($supplementary->isNotEmpty())
            <ul class="divide-y divide-line">
                @foreach ($supplementary as $file)
                    <li class="flex items-center justify-between gap-4 px-4 py-2 text-xs">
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
            <form method="POST" action="{{ route('revision.files.store', [$submission, 'supplementary']) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3 {{ $supplementary->isNotEmpty() ? 'border-t border-line' : '' }} p-4">
                @csrf
                <div class="flex-1 basis-64"><x-file-field name="file" label="Berkas pendukung (opsional)" /></div>
                <x-button type="submit" variant="outline" size="sm">Tambah berkas</x-button>
            <p class="w-full text-[0.6875rem] text-muted">Maksimal {{ $max }} berkas, 50 MB per berkas.</p>
        </form>
        @endif
    </div>
</x-panel>

<div class="mb-6" x-data="{ open: {{ $errors->has('author_response') || old('author_response') !== null ? 'true' : 'false' }} }" x-on:keydown.escape.window="open = false">
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gold/50 bg-white px-4 py-3 shadow-card">
        <div>
            <h3 class="text-sm font-bold tracking-tight text-ink">Kirim revisi</h3>
            <p class="mt-0.5 text-[0.6875rem] text-muted">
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
                                hint="Jelaskan tanggapan Anda atas setiap masukan dan perubahan yang dibuat." />
                </div>

                <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
                    <x-button type="button" variant="outline" size="sm" x-on:click="open = false">Batal</x-button>
                    <x-button type="submit" variant="gold" size="sm">Kirim revisi</x-button>
                </footer>
            </form>
        </div>
    @endif
</div>
