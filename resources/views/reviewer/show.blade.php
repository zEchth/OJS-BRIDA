{{-- reviewer/show.blade.php -- Naskah untuk reviewer (double-blind): tanpa data author, riwayat, atau komentar untuk editor. --}}
@php
    $size = fn ($bytes) => $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.').' MB' : number_format(max($bytes, 1024) / 1024, 0, ',', '.').' KB';
@endphp

<x-layouts.app :title="$submission->display_id" heading="Review Berjalan">
    <x-slot:actions>
        <x-button variant="outline" size="sm" :href="route('journal.review.active', $journal)">&larr; Review Berjalan</x-button>
    </x-slot:actions>

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-submission-id :id="$submission->id" />
        <h2 class="w-full text-xl font-bold tracking-tight text-ink sm:w-auto sm:flex-1">{{ trim($submission->prefix.' '.$submission->display_title) }}</h2>
    </div>

    @if ($errors->has('review'))
        <x-alert type="error" class="mb-6">{{ $errors->first('review') }}</x-alert>
    @endif

    @if ($review->status === 'completed')
        <x-panel class="mb-6" title="Review Anda" :subtitle="'Dikirim '.$review->submitted_at?->translatedFormat('j F Y H:i')">
            <dl class="divide-y divide-line text-sm">
                <div class="grid gap-1 px-5 py-3 sm:grid-cols-4"><dt class="font-semibold text-ink/70">Rekomendasi</dt><dd class="sm:col-span-3"><x-badge tone="gold">{{ $review->recommendationLabel() }}</x-badge></dd></div>
                <div class="grid gap-1 px-5 py-3 sm:grid-cols-4"><dt class="font-semibold text-ink/70">Komentar untuk author</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $review->comments_to_author }}</dd></div>
                <div class="grid gap-1 px-5 py-3 sm:grid-cols-4"><dt class="font-semibold text-ink/70">Komentar untuk editor</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $review->comments_to_editor ?: '-' }}</dd></div>
            </dl>
        </x-panel>

        @if ($canEdit)
            <x-panel class="mb-6" title="Ubah review" subtitle="Setiap perubahan disimpan sebagai versi baru dan Section Editor diberi tahu. Riwayat versi terlihat oleh Section Editor dan EIC.">
                <form method="POST" action="{{ route('journal.review.update', [$journal, $review]) }}" class="space-y-4 p-5">
                    @csrf
                    @method('PUT')
                    <x-select name="recommendation" label="Rekomendasi" required :options="$recommendations" :value="old('recommendation', $review->recommendation)" />
                    <x-textarea name="comments_to_author" label="Komentar untuk author" required rows="6" maxlength="5000" :value="old('comments_to_author', $review->comments_to_author)" hint="Minimal 10 karakter." />
                    <x-textarea name="comments_to_editor" label="Komentar untuk editor (opsional, rahasia)" rows="3" maxlength="5000" :value="old('comments_to_editor', $review->comments_to_editor)" />
                    <div class="flex justify-end">
                        <x-button type="submit" variant="gold">Simpan perubahan</x-button>
                    </div>
                </form>
            </x-panel>
        @else
            <x-alert type="info" class="mb-6">Review ini sudah terkunci dan tidak dapat diubah lagi.</x-alert>
        @endif

        @if ($revisions->count() > 1)
            <x-panel class="mb-6" title="Riwayat versi">
                <div class="p-5">@include('editorial.partials.review-versions', ['revisions' => $revisions])</div>
            </x-panel>
        @endif
    @elseif ($canSubmit)
        <x-panel class="mb-6" title="Kirim review" subtitle="Komentar untuk author terlihat oleh author (tanpa identitas Anda). Komentar untuk editor bersifat rahasia.">
            <form method="POST" action="{{ route('journal.review.submit', [$journal, $review]) }}" class="space-y-4 p-5">
                @csrf
                <x-select name="recommendation" label="Rekomendasi" required :options="$recommendations" :value="old('recommendation')" placeholder="Pilih rekomendasi" />
                <x-textarea name="comments_to_author" label="Komentar untuk author" required rows="6" maxlength="5000" :value="old('comments_to_author')" hint="Minimal 10 karakter." />
                <x-textarea name="comments_to_editor" label="Komentar untuk editor (opsional, rahasia)" rows="3" maxlength="5000" :value="old('comments_to_editor')" />
                <div class="flex justify-end">
                    <x-button type="submit" variant="gold">Kirim review</x-button>
                </div>
            </form>
        </x-panel>
    @endif

    @if ($review->status === 'completed' || $canSubmit)
        <x-panel class="mb-6" title="Lampiran review" :subtitle="$review->status === 'completed' ? 'Menambah atau menghapus lampiran menyimpan versi baru review.' : 'Lampiran dikirim bersama review Anda. Maksimal '.$attachmentMax.' berkas.'">
            @if ($errors->has('file'))
                <x-alert type="error" class="m-5">{{ $errors->first('file') }}</x-alert>
            @endif

            @if ($attachments->isEmpty())
                <p class="px-5 py-4 text-sm text-muted">Belum ada lampiran.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($attachments as $attachment)
                        <li class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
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
                <form method="POST" action="{{ route('journal.review.attachments.store', [$journal, $review]) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3 border-t border-line p-5">
                    @csrf
                    <div class="flex-1 basis-64"><x-file-field name="file" label="Tambah lampiran" required /></div>
                    <x-button type="submit" variant="outline" size="sm">Unggah</x-button>
                </form>
            @endif
        </x-panel>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-panel title="Naskah">
                <dl class="divide-y divide-line text-sm">
                    @if ($submission->subtitle)
                        <div class="grid gap-1 px-5 py-3 sm:grid-cols-4"><dt class="font-semibold text-ink/70">Subjudul</dt><dd class="sm:col-span-3">{{ $submission->subtitle }}</dd></div>
                    @endif
                    <div class="grid gap-1 px-5 py-3 sm:grid-cols-4"><dt class="font-semibold text-ink/70">Abstrak</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $submission->abstract ?: '-' }}</dd></div>
                    <div class="grid gap-1 px-5 py-3 sm:grid-cols-4"><dt class="font-semibold text-ink/70">Kata kunci</dt><dd class="sm:col-span-3">{{ implode(', ', $submission->keywords ?? []) ?: '-' }}</dd></div>
                </dl>
            </x-panel>

            @if ($authorResponse)
                <x-panel title="Balasan author" subtitle="Tanggapan author atas ronde review sebelumnya. Naskah di bawah adalah versi revisi.">
                    <p class="whitespace-pre-line px-5 py-4 text-sm text-ink">{{ $authorResponse }}</p>
                </x-panel>
            @endif

            <x-panel title="Berkas" subtitle="Hanya berkas yang disediakan untuk reviewer.">
                @if ($files->isEmpty())
                    <p class="px-5 py-4 text-sm text-muted">Belum ada berkas yang disediakan.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($files as $file)
                            <li class="px-5 py-3 text-sm">
                                <a href="{{ route('journal.review.files.download', [$journal, $review, $file]) }}" class="block truncate font-semibold text-ink underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                                <span class="block text-xs text-muted">{{ $file->file_type === $manuscript ? 'Naskah utama' : 'Berkas pendukung' }} · {{ $size($file->file_size ?? 0) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>

        <x-panel title="Ringkasan">
            <dl class="divide-y divide-line text-sm">
                <div class="px-5 py-3"><dt class="text-xs font-semibold text-ink/70">Seksi</dt><dd>{{ $submission->section->name }}</dd></div>
                <div class="px-5 py-3"><dt class="text-xs font-semibold text-ink/70">Jenis naskah</dt><dd>{{ $submission->manuscriptType->name }}</dd></div>
                <div class="px-5 py-3"><dt class="text-xs font-semibold text-ink/70">Tenggat review</dt><dd><x-due-badge :at="$review->deadline" /></dd></div>
            </dl>
        </x-panel>
    </div>
</x-layouts.app>
