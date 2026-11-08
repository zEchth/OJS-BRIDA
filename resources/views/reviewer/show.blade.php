{{-- reviewer/show.blade.php -- Naskah untuk reviewer (double-blind): tanpa data author, riwayat, atau komentar untuk editor. --}}
@php
    $size = fn ($bytes) => $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.').' MB' : number_format(max($bytes, 1024) / 1024, 0, ',', '.').' KB';
@endphp

<x-layouts.app :title="$submission->display_id" heading="Review Berjalan">
    <x-slot:actions>
        <x-button variant="outline" size="sm" :href="route('journal.review.active', $journal)">&larr; Review Berjalan</x-button>
    </x-slot:actions>

    <div class="mb-4 flex flex-col items-start gap-2">
        <x-submission-id :id="$submission->id" />
        <h2 class="text-xl font-bold tracking-tight text-ink">{{ trim($submission->prefix.' '.$submission->display_title) }}</h2>
    </div>

    @if ($errors->has('review'))
        <x-alert type="error" class="mb-6">{{ $errors->first('review') }}</x-alert>
    @endif

    @if ($review->status === 'completed')
        <x-panel class="mb-6" title="Review Anda" :subtitle="'Dikirim '.\App\Support\Wita::format($review->submitted_at)">
            <dl class="divide-y divide-line text-sm">
                <div class="grid gap-1 px-5 py-3 sm:grid-cols-4"><dt class="font-semibold text-ink/70">Rekomendasi</dt><dd class="sm:col-span-3"><x-badge tone="gold">{{ $review->recommendationLabel() }}</x-badge></dd></div>
                <div class="grid gap-1 px-5 py-3 sm:grid-cols-4"><dt class="font-semibold text-ink/70">Komentar untuk author</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $review->comments_to_author }}</dd></div>
                <div class="grid gap-1 px-5 py-3 sm:grid-cols-4"><dt class="font-semibold text-ink/70">Komentar untuk editor</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $review->comments_to_editor ?: '-' }}</dd></div>
            </dl>
        </x-panel>

        @include('reviewer.partials.attachments-panel')

        @if ($canEdit)
            @include('reviewer.partials.review-modal', [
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
            <x-alert type="info" class="mb-6">Review ini sudah terkunci dan tidak dapat diubah lagi.</x-alert>
        @endif

        @if ($revisions->count() > 1)
            <x-panel class="mb-6" title="Riwayat versi">
                <div class="p-5">@include('editorial.partials.review-versions', ['revisions' => $revisions])</div>
            </x-panel>
        @endif
    @elseif ($canSubmit)
        @include('reviewer.partials.attachments-panel')

        @include('reviewer.partials.review-modal', [
            'title'          => 'Kirim review',
            'description'    => 'Komentar untuk author terlihat oleh author (tanpa identitas Anda). Komentar untuk editor bersifat rahasia. Minimal satu lampiran wajib diunggah.',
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

    <div class="grid items-start gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-panel title="Naskah">
                <dl class="divide-y divide-line text-xs">
                    @if ($submission->subtitle)
                        <div class="grid gap-0.5 px-4 py-2 sm:grid-cols-4"><dt class="font-semibold text-ink/70">Subjudul</dt><dd class="sm:col-span-3">{{ $submission->subtitle }}</dd></div>
                    @endif
                    <div class="grid gap-0.5 px-4 py-2 sm:grid-cols-4"><dt class="font-semibold text-ink/70">Abstrak</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $submission->abstract ?: '-' }}</dd></div>
                    <div class="grid gap-0.5 px-4 py-2 sm:grid-cols-4"><dt class="font-semibold text-ink/70">Kata kunci</dt><dd class="sm:col-span-3">{{ implode(', ', $submission->keywords ?? []) ?: '-' }}</dd></div>
                </dl>
            </x-panel>

            @if ($authorResponse)
                <x-panel title="Balasan author" subtitle="Tanggapan author atas ronde review sebelumnya. Naskah di bawah adalah versi revisi.">
                    <p class="whitespace-pre-line px-4 py-3 text-xs text-ink">{{ $authorResponse }}</p>
                </x-panel>
            @endif

            <x-panel title="Berkas" subtitle="Hanya berkas yang disediakan untuk reviewer.">
                @if ($files->isEmpty())
                    <p class="px-4 py-3 text-xs text-muted">Belum ada berkas yang disediakan.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($files as $file)
                            <li class="px-4 py-2 text-xs">
                                <a href="{{ route('journal.review.files.download', [$journal, $review, $file]) }}" class="block truncate font-semibold text-ink underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                                <span class="block text-[11px] text-muted">{{ $file->file_type === \App\Models\SubmissionFile::TYPE_TRACKED_CHANGES ? $file->revisionLabel() : ($file->file_type === $manuscript ? 'Naskah utama' : 'Berkas pendukung') }} · {{ $size($file->file_size ?? 0) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>

        <x-panel title="Ringkasan">
            <dl class="divide-y divide-line text-xs">
                <div class="px-4 py-2"><dt class="text-[11px] font-semibold text-ink/70">Seksi</dt><dd>{{ $submission->section->name }}</dd></div>
                <div class="px-4 py-2"><dt class="text-[11px] font-semibold text-ink/70">Jenis naskah</dt><dd>{{ $submission->manuscriptType->name }}</dd></div>
                <div class="px-4 py-2"><dt class="text-[11px] font-semibold text-ink/70">Tenggat review</dt><dd><x-due-badge :at="$review->deadline" /></dd></div>
            </dl>
        </x-panel>
    </div>
</x-layouts.app>
