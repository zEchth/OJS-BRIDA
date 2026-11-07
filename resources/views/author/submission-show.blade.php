{{-- author/submission-show.blade.php -- Detail naskah untuk author. Hanya baca; draft punya tombol lanjutkan. --}}
@php
    $row   = 'grid gap-1 px-5 py-3 text-sm sm:grid-cols-4';
    $size  = fn ($bytes) => $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.').' MB' : number_format(max($bytes, 1024) / 1024, 0, ',', '.').' KB';
    $statusLabel = fn (?string $value) => \App\Enums\SubmissionStatus::tryFrom((string) $value)?->label() ?? $value;
@endphp

<x-layouts.app :title="$submission->display_id" heading="Naskah Saya">
    <x-slot:actions>
        <x-button variant="outline" size="sm" :href="route('submissions.index')">&larr; Naskah Saya</x-button>
    </x-slot:actions>

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-submission-id :id="$submission->id" />
        <x-status-badge :status="$submission->status->value" />
        <h2 class="w-full text-xl font-bold tracking-tight text-ink sm:w-auto sm:flex-1">{{ $submission->display_title }}</h2>
    </div>

    @if ($screeningRejection)
        <x-panel class="mb-6" title="Keputusan editor" subtitle="Naskah ditolak pada tahap screening (desk reject).">
            <p class="whitespace-pre-line p-5 text-sm text-ink">{{ $screeningRejection }}</p>
        </x-panel>
    @endif

    @include('author.partials.decision-letters')

    @if ($canRevise && $activeRevision)
        @include('author.partials.revision-form')
    @endif

    @include('author.partials.revisions')

    @if ($submission->isDraft())
        <x-panel class="mb-6" title="Draft belum dikirim" subtitle="Lanjutkan pengisian di langkah yang belum lengkap, lalu kirim naskah.">
            <div class="flex justify-end p-5">
                <x-button variant="gold" :href="route($submission->resumeRoute(), $submission)">Lanjutkan</x-button>
            </div>
        </x-panel>
    @endif

    @can('withdraw', $submission)
        <x-panel class="mb-6" title="Tarik naskah" subtitle="Naskah dapat ditarik selama belum diterima untuk penyuntingan. Setelah ditarik, naskah tidak diproses lagi.">
            <form method="POST" action="{{ route('submissions.withdraw', $submission) }}"
                  x-data="{ open: {{ $errors->has('reason') ? 'true' : 'false' }} }"
                  data-confirm="Tarik naskah ini? Tindakan ini tidak dapat dibatalkan."
                  class="space-y-4 p-5">
                @csrf
                <div x-show="! open" class="flex justify-end">
                    <x-button variant="outline" size="sm" x-on:click="open = true">Tarik naskah&hellip;</x-button>
                </div>
                <div x-show="open" x-cloak class="space-y-4">
                    <x-textarea name="reason" label="Alasan penarikan (opsional)" rows="3" maxlength="1000" />
                    <div class="flex justify-end gap-2">
                        <x-button variant="outline" size="sm" x-on:click="open = false">Batal</x-button>
                        <x-button type="submit" variant="danger" size="sm">Tarik naskah</x-button>
                    </div>
                </div>
            </form>
        </x-panel>
    @endcan

    @can('delete', $submission)
        <x-panel class="mb-6" title="Hapus draft">
            <form method="POST" action="{{ route('submissions.destroy', $submission) }}"
                  data-confirm="Hapus draft ini beserta semua berkasnya secara permanen?"
                  class="flex flex-wrap items-center justify-between gap-4 p-5">
                @csrf
                @method('DELETE')
                <p class="max-w-md text-sm text-ink/80">Draft dan semua berkas yang sudah diunggah dihapus permanen. Untuk pindah jurnal, hapus draft lalu mulai yang baru.</p>
                <x-button type="submit" variant="danger" size="sm"><x-icon name="trash" class="h-4 w-4" /> Hapus draft</x-button>
            </form>
        </x-panel>
    @endcan

    <div class="grid items-start gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-panel title="Metadata">
                <dl class="divide-y divide-line">
                    <div class="{{ $row }}"><dt class="font-semibold text-ink/70">Judul</dt><dd class="font-semibold sm:col-span-3">{{ trim($submission->prefix.' '.$submission->display_title) }}</dd></div>
                    @if ($submission->subtitle)
                        <div class="{{ $row }}"><dt class="font-semibold text-ink/70">Subjudul</dt><dd class="sm:col-span-3">{{ $submission->subtitle }}</dd></div>
                    @endif
                    <div class="{{ $row }}"><dt class="font-semibold text-ink/70">Abstrak</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $submission->abstract ?: '-' }}</dd></div>
                    <div class="{{ $row }}"><dt class="font-semibold text-ink/70">Kata kunci</dt><dd class="sm:col-span-3">{{ implode(', ', $submission->keywords ?? []) ?: '-' }}</dd></div>
                    @if ($submission->comments_for_editor)
                        <div class="{{ $row }}"><dt class="font-semibold text-ink/70">Komentar untuk editor</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $submission->comments_for_editor }}</dd></div>
                    @endif
                </dl>
            </x-panel>

            <x-panel title="Penulis">
                @if ($submission->contributors->isEmpty())
                    <p class="px-5 py-4 text-sm text-muted">Belum ada penulis tercatat.</p>
                @else
                    <ol class="divide-y divide-line">
                        @foreach ($submission->contributors as $contributor)
                            <li class="px-5 py-3 text-sm">
                                <span class="font-semibold text-ink">{{ $loop->iteration }}. {{ $contributor->author_name }}</span>
                                @if ($contributor->is_corresponding) <x-badge tone="gold">Korespondensi</x-badge> @endif
                                <span class="block text-xs text-muted">{{ collect([$contributor->email, $contributor->affiliation, $countries[$contributor->country] ?? null])->filter()->implode(' · ') }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-panel>

            <x-panel title="Berkas">
                @if ($files->isEmpty())
                    <p class="px-5 py-4 text-sm text-muted">Belum ada berkas.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($files as $file)
                            <li class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                                <span class="min-w-0">
                                    <a href="{{ route('submissions.files.download', [$submission, $file]) }}" class="block truncate font-semibold text-ink underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                                    <span class="block text-xs text-muted">{{ $file->file_type === $manuscript ? 'Naskah utama' : 'Berkas pendukung' }} · {{ $size($file->file_size ?? 0) }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>

        <div class="space-y-6">
            <x-panel title="Ringkasan">
                <dl class="divide-y divide-line text-sm">
                    <div class="px-5 py-3"><dt class="text-xs font-semibold text-ink/70">Jurnal</dt><dd>{{ $submission->journal->name }}</dd></div>
                    <div class="px-5 py-3"><dt class="text-xs font-semibold text-ink/70">Seksi</dt><dd>{{ $submission->section->name }}</dd></div>
                    <div class="px-5 py-3"><dt class="text-xs font-semibold text-ink/70">Jenis naskah</dt><dd>{{ $submission->manuscriptType->name }}</dd></div>
                    <div class="px-5 py-3"><dt class="text-xs font-semibold text-ink/70">Dikirim</dt><dd>{{ $submission->submitted_at?->translatedFormat('j F Y H:i') ?? 'Belum dikirim' }}</dd></div>
                </dl>
            </x-panel>

            <x-panel title="Riwayat">
                @if ($history->isEmpty())
                    <p class="px-5 py-4 text-sm text-muted">Belum ada riwayat.</p>
                @else
                    <ol class="divide-y divide-line">
                        @foreach ($history as $log)
                            <li class="px-5 py-3 text-sm">
                                <p class="font-semibold text-ink">{{ $historyLabels[$log->action] }}</p>
                                @if ($log->from_status || $log->to_status)
                                    <p class="text-xs text-ink/70">{{ $statusLabel($log->from_status) }} &rarr; {{ $statusLabel($log->to_status) }}</p>
                                @endif
                                @if ($log->description && in_array($log->action, $ownActions, true))
                                    <p class="mt-1 whitespace-pre-line text-xs text-ink/80">{{ $log->description }}</p>
                                @endif
                                <p class="mt-0.5 text-xs text-muted">{{ $log->created_at->translatedFormat('j F Y H:i') }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-panel>
        </div>
    </div>
</x-layouts.app>
