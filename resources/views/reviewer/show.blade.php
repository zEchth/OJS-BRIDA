{{-- reviewer/show.blade.php -- Naskah untuk reviewer (double-blind): tanpa data author, riwayat, atau komentar untuk editor. --}}
@php
    $row  = 'grid gap-0.5 px-4 py-2 text-sm sm:grid-cols-4';
    $size = \App\Support\FileSize::format(...);
@endphp

<x-layouts.app :title="$submission->display_id" heading="Review Berjalan">
    <x-slot:actions>
        <x-button size="sm" :href="route('journal.review.active', $journal)">&larr; Review Berjalan</x-button>
    </x-slot:actions>

    <div class="mb-4 flex flex-col items-start gap-2">
        <x-submission-id :id="$submission->id" />
        <h2 class="text-xl font-bold tracking-tight text-ink">{{ trim($submission->prefix.' '.$submission->display_title) }}</h2>
    </div>

    <x-panel class="sticky top-24 z-20 mb-stack" x-data="{ stuck: false }" x-init="stuck = $el.getBoundingClientRect().top <= 97" x-on:scroll.window.passive="stuck = $el.getBoundingClientRect().top <= 97"
             x-bind:class="stuck && 'shadow-sticky!'">
        <div class="p-4" x-data="{ open: false }">
            @if ($files->isEmpty())
                <p class="text-sm text-muted">Belum ada submission yang disediakan.</p>
            @else
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm text-muted">{{ $files->count() }} submission</p>
                    <button type="button" class="inline-flex items-center gap-1.5 text-sm font-semibold text-gold-dark hover:underline" x-on:click="open = ! open" x-bind:aria-expanded="open">
                        <span x-show="! open">Lihat submission</span>
                        <span x-show="open" x-cloak>Sembunyikan submission</span>
                        <x-icon name="chevron-down" class="h-3.5 w-3.5 transition" x-bind:class="open && 'rotate-180'" />
                    </button>
                </div>
                <ul x-show="open" x-cloak class="mt-2 max-h-72 divide-y divide-line overflow-y-auto rounded-lg border border-line-strong bg-white">
                    @foreach ($files as $file)
                        <li><x-file-card :name="$file->reviewerName($submission)" :url="route('journal.review.files.download', [$journal, $review, $file])"
                                         :caption="$file->file_type === \App\Models\SubmissionFile::TYPE_TRACKED_CHANGES ? $file->revisionLabel() : ($file->file_type === $manuscript ? 'Naskah utama' : 'Berkas pendukung')" :size="$size($file->file_size ?? 0)" /></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-panel>

    @if ($errors->has('review'))
        <x-alert type="error" class="mb-6">{{ $errors->first('review') }}</x-alert>
    @endif

    {{-- Dibaca sebelum menilai, jadi di atas kartu review. Dibatasi tingginya agar balasan panjang tidak mendorong tombol jauh ke bawah --}}
    @if ($authorResponse)
        <x-panel class="mb-stack" title="Balasan author" subtitle="Tanggapan author atas ronde review sebelumnya. Berkas di atas adalah versi revisi.">
            <p class="max-h-72 overflow-y-auto whitespace-pre-line px-panel-dense py-3 text-sm text-ink" tabindex="0">{{ $authorResponse }}</p>
        </x-panel>
    @endif

    @if ($review->status === 'completed')
        <x-panel class="mb-stack" title="Review Anda" :meta="'Dikirim '.\App\Support\Wita::format($review->submitted_at)">
            <dl class="divide-y divide-line text-sm">
                <div class="grid gap-1 px-4 py-2 sm:grid-cols-4"><dt class="font-semibold text-ink-soft">Rekomendasi</dt><dd class="sm:col-span-3"><x-badge tone="gold">{{ $review->recommendationLabel() }}</x-badge></dd></div>
                <div class="grid gap-1 px-4 py-2 sm:grid-cols-4"><dt class="font-semibold text-ink-soft">Komentar untuk author</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $review->comments_to_author }}</dd></div>
                <div class="grid gap-1 px-4 py-2 sm:grid-cols-4"><dt class="font-semibold text-ink-soft">Komentar untuk editor</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $review->comments_to_editor ?: '-' }}</dd></div>
            </dl>
        </x-panel>

        @if ($canEdit)
            @include('reviewer.partials.review-modal', [
                'withAttachments' => true,
                'title'          => 'Ubah review',
                'description'    => 'Setiap perubahan disimpan sebagai versi baru dan Section Editor diberi tahu. Riwayat versi terlihat oleh Section Editor dan EIC.',
                'buttonLabel'    => 'Ubah review',
                'submitLabel'    => 'Simpan perubahan',
                'action'         => route('journal.review.update', [$journal, $review]),
                'method'         => 'PUT',
                'confirm'        => 'Simpan perubahan review? Perubahan disimpan sebagai versi baru dan Section Editor diberi tahu.',
                'attachmentCount' => $attachments->count(),
                'recommendations' => $recommendations,
                'values'         => ['recommendation' => $review->recommendation, 'comments_to_author' => $review->comments_to_author, 'comments_to_editor' => $review->comments_to_editor],
            ])
        @else
            @include('reviewer.partials.attachments-panel')
            <x-alert type="info" class="mb-6">Review ini sudah terkunci dan tidak dapat diubah lagi.</x-alert>
        @endif

        @if ($revisions->count() > 1)
            <x-panel class="mb-stack" title="Riwayat versi">
                <div class="p-panel">@include('editorial.partials.review-versions', ['revisions' => $revisions])</div>
            </x-panel>
        @endif
    @elseif ($canSubmit)
        @include('reviewer.partials.review-modal', [
            'withAttachments' => true,
            'title'          => 'Kirim review',
            'buttonLabel'    => 'Kirim review',
            'submitLabel'    => 'Kirim review',
            'action'         => route('journal.review.submit', [$journal, $review]),
            'method'         => 'POST',
            'confirm'        => 'Kirim review ini? Setelah dikirim, review langsung dibaca editor dan hanya bisa diubah selama belum terkunci.',
            'recommendations' => $recommendations,
            'values'         => [],
            'attachmentCount' => $attachments->count(),
            'requireAttachment' => true,
            'placeholder'    => 'Pilih rekomendasi',
        ])
    @endif

    {{-- Satu kartu seperti Metadata di sisi editorial, tetapi tanpa data author dan komentar untuk editor (double blind) --}}
    <x-panel icon="file-text" title="Metadata">
        <div class="space-y-3 p-panel-dense">
            <dl class="divide-y divide-line overflow-hidden rounded-lg border border-line-strong">
                <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Seksi</dt><dd class="sm:col-span-3">{{ $submission->section->name }}</dd></div>
                <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Jenis naskah</dt><dd class="sm:col-span-3">{{ $submission->manuscriptType->name }}</dd></div>
                <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Tenggat review</dt><dd class="sm:col-span-3"><x-due-badge :at="$review->deadline" :closed="$review->status !== \App\Models\Review::STATUS_ACCEPTED" /></dd></div>
            </dl>
            <dl class="divide-y divide-line overflow-hidden rounded-lg border border-line-strong">
                <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Judul</dt><dd class="font-semibold sm:col-span-3">{{ trim($submission->prefix.' '.$submission->display_title) }}</dd></div>
                @if ($submission->subtitle)
                    <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Subjudul</dt><dd class="sm:col-span-3">{{ $submission->subtitle }}</dd></div>
                @endif
                <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Abstrak</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $submission->abstract ?: '-' }}</dd></div>
                <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Kata kunci</dt><dd class="sm:col-span-3">{{ implode(', ', $submission->keywords ?? []) ?: '-' }}</dd></div>
            </dl>
        </div>
    </x-panel>
</x-layouts.app>
