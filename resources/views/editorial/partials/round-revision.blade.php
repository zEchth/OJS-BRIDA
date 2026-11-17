{{-- editorial/partials/round-revision.blade.php -- Satu revisi author (berkas dan balasan), dibedakan dari percakapan. Param: $sent --}}
@php
    $levelLabels = ['minor_revision' => 'Revisi minor', 'major_revision' => 'Revisi major'];
    $dlRoute     = $downloadRoute ?? 'journal.editorial.submissions.files.download';
    $size        = fn ($bytes) => $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.').' MB' : number_format(max($bytes, 1024) / 1024, 0, ',', '.').' KB';
@endphp
<article class="overflow-hidden rounded-xl border border-dashed border-info/50 bg-info-soft/30">
    <header class="flex flex-wrap items-center gap-x-3 gap-y-1 border-b border-info/20 px-3 py-2">
        <div class="min-w-0">
            <h4 class="text-xs font-bold text-ink">Revisi ke-{{ $sent->revision_number }} ({{ $levelLabels[$sent->decision->decision] ?? 'Revisi' }})</h4>
            <p class="text-[0.6875rem] text-muted">
                @if ($sent->submitted_at) Dikirim author {{ \App\Support\Wita::format($sent->submitted_at) }} @endif
                @if ($sent->due_date) · tenggat {{ $sent->due_date->translatedFormat('j F Y') }} @endif
            </p>
        </div>
        <x-badge :tone="$sent->status === 'checked' ? 'ok' : 'warn'" class="ml-auto">{{ $sent->status === 'checked' ? 'Sudah diperiksa' : 'Menunggu pemeriksaan' }}</x-badge>
    </header>

    <dl class="divide-y divide-info/15 text-xs">
        <div class="grid gap-1 px-3 py-2 sm:grid-cols-4"><dt class="flex items-start gap-1.5 font-semibold text-ink/70"><x-icon name="user" class="mt-0.5 h-3 w-3 shrink-0" /> Balasan author</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $sent->author_response }}</dd></div>
        <div class="grid gap-1 px-3 py-2 sm:grid-cols-4">
            <dt class="flex items-start gap-1.5 font-semibold text-ink/70"><x-icon name="paperclip" class="mt-0.5 h-3 w-3 shrink-0" /> Berkas revisi</dt>
            <dd class="sm:col-span-3">
                <ul class="space-y-1">
                    @foreach ($sent->files as $file)
                        <li><a href="{{ route($dlRoute, [$journal, $submission, $file]) }}" class="font-semibold text-ink underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                            <span class="text-[0.6875rem] text-muted">{{ $file->revisionLabel() }} · {{ $size($file->file_size ?? 0) }}</span></li>
                    @endforeach
                </ul>
            </dd>
        </div>
        @if ($sent->status === 'checked')
            <div class="grid gap-1 px-3 py-2 sm:grid-cols-4"><dt class="flex items-start gap-1.5 font-semibold text-ink/70"><x-icon name="clipboard-check" class="mt-0.5 h-3 w-3 shrink-0" /> Diperiksa</dt><dd class="sm:col-span-3">{{ \App\Support\Wita::format($sent->checked_at) }} oleh {{ $sent->checker?->name ?? '-' }}{{ $sent->needs_re_review ? ' · perlu review ulang' : ' · tanpa review ulang' }}</dd></div>
            <div class="grid gap-1 px-3 py-2 sm:grid-cols-4"><dt class="flex items-start gap-1.5 font-semibold text-ink/70"><x-icon name="lock" class="mt-0.5 h-3 w-3 shrink-0" /> Catatan pemeriksaan</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $sent->check_notes ?: '-' }}</dd></div>
        @endif
    </dl>
</article>
