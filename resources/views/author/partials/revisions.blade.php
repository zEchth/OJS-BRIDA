{{-- author/partials/revisions.blade.php -- Revisi yang sudah dikirim author (baca-saja). --}}
@foreach ($revisions as $sent)
    <x-panel class="mb-6" :title="'Revisi ke-'.$sent->revision_number" :subtitle="$sent->submitted_at ? 'Dikirim '.$sent->submitted_at->translatedFormat('j F Y H:i') : null">
        <div class="space-y-4 p-5 text-sm">
            <div>
                <h3 class="mb-1 font-semibold text-ink">Balasan untuk reviewer</h3>
                <p class="whitespace-pre-line text-ink/90">{{ $sent->author_response }}</p>
            </div>
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($sent->files as $file)
                    <li><a href="{{ route('submissions.files.download', [$submission, $file]) }}" class="underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                        <span class="text-xs text-muted">{{ $file->file_type === \App\Models\SubmissionFile::TYPE_MANUSCRIPT ? 'Naskah revisi' : 'Berkas pendukung' }}</span></li>
                @endforeach
            </ul>
        </div>
    </x-panel>
@endforeach
