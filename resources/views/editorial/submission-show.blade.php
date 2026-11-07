{{-- editorial/submission-show.blade.php -- Detail naskah untuk EIC (hanya baca; aksi keputusan di tiket berikutnya). --}}
@php
    $row   = 'grid gap-1 px-5 py-3 text-sm sm:grid-cols-4';
    $size  = fn ($bytes) => $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.').' MB' : number_format(max($bytes, 1024) / 1024, 0, ',', '.').' KB';
    $statusLabel = fn (?string $value) => \App\Enums\SubmissionStatus::tryFrom((string) $value)?->label() ?? $value;
    $snapshot = collect($submission->requirements_snapshot ?? []);
@endphp

<x-layouts.app :title="$submission->display_id" :heading="$heading ?? 'Screening'">
    <x-slot:actions>
        <x-button variant="outline" size="sm" :href="$backUrl ?? route('journal.editorial.screening', $journal)">&larr; {{ $backLabel ?? 'Screening' }}</x-button>
    </x-slot:actions>

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-submission-id :id="$submission->id" />
        <x-status-badge :status="$submission->status->value" />
        @if ($ready ?? false)
            <x-badge tone="ok" :dot="true">Siap dievaluasi</x-badge>
        @endif
        <h2 class="w-full text-xl font-bold tracking-tight text-ink sm:w-auto sm:flex-1">{{ $submission->display_title }}</h2>
    </div>

    @if ($errors->has('review') || $errors->has('reviewer_id'))
        <x-alert type="error" class="mb-6">{{ $errors->first('review') ?: $errors->first('reviewer_id') }}</x-alert>
    @endif
    @if ($errors->has('screening'))
        <x-alert type="error" class="mb-6">{{ $errors->first('screening') }}</x-alert>
    @endif

    @if ($conflict)
        <x-alert type="warning" class="mb-6">Anda adalah penulis naskah ini sehingga tidak dapat memutuskannya. EIC lain harus memprosesnya.</x-alert>
    @elseif ($canScreen)
        <x-panel class="mb-6" title="Keputusan screening" subtitle="Teruskan naskah ke review dengan memilih Section Editor, atau tolak (desk reject).">
            <div class="grid divide-y divide-line lg:grid-cols-2 lg:divide-x lg:divide-y-0">
                <div class="p-5">
                    <h3 class="mb-3 text-sm font-bold text-ink">Teruskan ke review</h3>
                    @if ($candidates->isEmpty())
                        <x-alert type="warning">Seksi ini belum punya Section Editor aktif. Minta Admin Jurnal menambahkannya di Seksi &amp; Jenis Naskah sebelum naskah dapat diteruskan.</x-alert>
                    @else
                        <form method="POST" action="{{ route('journal.editorial.submissions.send-to-review', [$journal, $submission]) }}" class="space-y-4">
                            @csrf
                            <x-select name="section_editor_id" label="Section Editor" required :options="$candidates->pluck('name', 'id')->all()" :value="old('section_editor_id')" placeholder="Pilih Section Editor" />
                            <x-textarea name="internal_notes" label="Catatan internal (opsional, tidak terlihat author)" rows="3" maxlength="2000" :value="old('internal_notes')" />
                            <div class="flex justify-end">
                                <x-button type="submit" variant="gold">Teruskan ke review</x-button>
                            </div>
                        </form>
                    @endif
                </div>

                <div class="p-5">
                    <h3 class="mb-3 text-sm font-bold text-ink">Tolak (desk reject)</h3>
                    <form method="POST" action="{{ route('journal.editorial.submissions.desk-reject', [$journal, $submission]) }}"
                          data-confirm="Tolak naskah ini? Keputusan desk reject bersifat final dan tidak dapat dibatalkan."
                          class="space-y-4">
                        @csrf
                        <x-textarea name="comments_to_author" label="Alasan untuk author" required rows="4" maxlength="5000" :value="old('comments_to_author')" hint="Alasan ini ditampilkan kepada author." />
                        <x-textarea name="reject_notes" label="Catatan internal (opsional, tidak terlihat author)" rows="2" maxlength="2000" :value="old('reject_notes')" />
                        <div class="flex justify-end">
                            <x-button type="submit" variant="danger">Tolak naskah</x-button>
                        </div>
                    </form>
                </div>
            </div>
        </x-panel>
    @endif

    @if ($reviewPanel ?? false)
        @include('editorial.partials.reviewers-panel')
    @endif

    @if (($canRecommend ?? false) || ! empty($recommendations ?? null) && $recommendations->isNotEmpty())
        @include('editorial.partials.recommendation-panel')
    @endif

    @if (isset($revisions) && $revisions->isNotEmpty())
        @include('editorial.partials.revisions-panel')
    @endif

    @if (isset($decisions))
        @include('editorial.partials.decision-panel')
    @endif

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
                    <div class="{{ $row }}"><dt class="font-semibold text-ink/70">Komentar untuk editor</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $submission->comments_for_editor ?: '-' }}</dd></div>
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
                                @if ($contributor->user_id === $submission->author_id) <x-badge tone="neutral">Pengirim</x-badge> @endif
                                <span class="block text-xs text-muted">{{ collect([$contributor->email, $contributor->affiliation, $countries[$contributor->country] ?? null, $contributor->orcid])->filter()->implode(' · ') }}</span>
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
                                    <a href="{{ route($downloadRoute ?? 'journal.editorial.submissions.files.download', [$journal, $submission, $file]) }}" class="block truncate font-semibold text-ink underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                                    <span class="block text-xs text-muted">{{ $file->file_type === $manuscript ? 'Naskah utama' : 'Berkas pendukung' }} · {{ $size($file->file_size ?? 0) }}</span>
                                </span>
                                @unless ($file->visible_to_reviewer)
                                    <x-badge tone="neutral">Tidak terlihat reviewer</x-badge>
                                @endunless
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>

            <x-panel title="Persyaratan yang disetujui author" :subtitle="$submission->requirements_agreed_at ? 'Disetujui '.$submission->requirements_agreed_at->translatedFormat('j F Y H:i') : null">
                @if ($snapshot->isEmpty())
                    <p class="px-5 py-4 text-sm text-muted">Tidak ada butir persyaratan yang dicentang.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($snapshot as $item)
                            <li class="flex items-start gap-2 px-5 py-3 text-sm">
                                <x-icon name="check-circle" class="mt-0.5 h-4 w-4 shrink-0 text-ok" />
                                <span>{{ $item['content'] ?? '' }} @if (! empty($item['is_required'])) <span class="text-xs text-muted">(wajib)</span> @endif</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>

        <div class="space-y-6">
            <x-panel title="Ringkasan">
                <dl class="divide-y divide-line text-sm">
                    <div class="px-5 py-3"><dt class="text-xs font-semibold text-ink/70">Author (pengirim)</dt><dd>{{ $submission->author->name }}<span class="block text-xs text-muted">{{ $submission->author->email }}</span></dd></div>
                    <div class="px-5 py-3"><dt class="text-xs font-semibold text-ink/70">Seksi</dt><dd>{{ $submission->section->name }}</dd></div>
                    <div class="px-5 py-3"><dt class="text-xs font-semibold text-ink/70">Jenis naskah</dt><dd>{{ $submission->manuscriptType->name }}</dd></div>
                    <div class="px-5 py-3"><dt class="text-xs font-semibold text-ink/70">Dikirim</dt><dd>{{ $submission->submitted_at?->translatedFormat('j F Y H:i') ?? '-' }}</dd></div>
                    <div class="px-5 py-3"><dt class="text-xs font-semibold text-ink/70">Tenggat tahap</dt><dd><x-due-badge :at="$submission->due_at" /></dd></div>
                </dl>
            </x-panel>

            <x-panel title="Riwayat">
                @if ($history->isEmpty())
                    <p class="px-5 py-4 text-sm text-muted">Belum ada riwayat.</p>
                @else
                    <ol class="divide-y divide-line">
                        @foreach ($history as $log)
                            <li class="px-5 py-3 text-sm">
                                <p class="font-semibold text-ink">{{ $actions[$log->action] ?? $log->action }}</p>
                                @if ($log->from_status || $log->to_status)
                                    <p class="text-xs text-ink/70">{{ $statusLabel($log->from_status) }} &rarr; {{ $statusLabel($log->to_status) }}</p>
                                @endif
                                @if ($log->description)
                                    <p class="mt-1 whitespace-pre-line text-xs text-ink/80">{{ $log->description }}</p>
                                @endif
                                <p class="mt-0.5 text-xs text-muted">{{ $log->user?->name ?? 'Sistem' }} · {{ $log->created_at->translatedFormat('j F Y H:i') }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-panel>
        </div>
    </div>
</x-layouts.app>
