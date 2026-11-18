{{-- copyeditor/show.blade.php -- Tugas copyediting satu naskah: unduh naskah final, unggah hasil sunting, kirim ke author, lalu perbaikan bila diminta. --}}
@php
    $size   = \App\Support\FileSize::format(...);
    $label  = 'text-[0.625rem] font-semibold uppercase tracking-wide text-muted';
    $correctionVersion = \App\Models\SubmissionFile::COPYEDIT_CORRECTION_VERSION;
    $firstFiles        = $files->where('version_number', '!=', $correctionVersion);
    $correctionFiles   = $files->where('version_number', $correctionVersion);
    $firstSent         = $copyediting->sent_to_author_at !== null;
    $correcting = $phase === \App\Models\Copyediting::PHASE_CORRECTING;
    $editable   = $canEdit && ($phase === \App\Models\Copyediting::PHASE_DRAFTING || $correcting);
@endphp
<x-layouts.app :title="$submission->display_id" heading="Tugas Copyediting">
    <x-slot:actions>
        <x-button size="sm" :href="route('journal.copyediting.index', $journal)">&larr; Penugasan</x-button>
    </x-slot:actions>

    <div class="mb-3 flex flex-wrap items-center gap-x-3 gap-y-2">
        <x-submission-id :id="$submission->id" />
        <x-status-badge :status="$submission->status->value" />
        <h2 class="order-last w-full text-lg font-bold tracking-tight text-ink">{{ $submission->display_title }}</h2>
    </div>

    @if ($errors->has('copyedit'))
        <x-alert type="error" class="mb-3">{{ $errors->first('copyedit') }}</x-alert>
    @endif

    <div class="space-y-3">
        <x-panel title="Naskah dan penugasan" icon="file-text">
            <div class="space-y-2 px-3 py-2.5 text-sm">
                <dl class="grid gap-x-3 gap-y-1.5 sm:grid-cols-2 lg:grid-cols-4">
                    <div><dt class="{{ $label }}">Seksi</dt><dd class="truncate text-ink/80">{{ $submission->section->name }}</dd></div>
                    <div><dt class="{{ $label }}">Jenis</dt><dd class="truncate text-ink/80">{{ $submission->manuscriptType->name }}</dd></div>
                    <div><dt class="{{ $label }}">Tenggat</dt><dd><x-due-badge :at="$copyediting->isCompleted() ? null : $copyediting->due_date" /></dd></div>
                    <div><dt class="{{ $label }}">Ditugaskan oleh</dt><dd class="truncate text-ink/80">{{ $copyediting->assigner->name }}</dd></div>
                </dl>
                @if ($copyediting->notes)
                    <div class="rounded-md bg-sand/70 px-2.5 py-1.5">
                        <p class="{{ $label }}">Catatan penugasan</p>
                        <p class="whitespace-pre-line text-ink/80">{{ $copyediting->notes }}</p>
                    </div>
                @endif
                @if ($manuscript)
                    <div class="overflow-hidden rounded-lg border border-line-strong bg-white"><x-file-card :name="$manuscript->file_name" :url="route('journal.copyediting.files.download', [$journal, $submission, $manuscript])"
                                 caption="Naskah final untuk disunting" :size="$size($manuscript->file_size ?? 0)" /></div>
                @else
                    <div class="rounded-md border border-line px-2.5 py-1.5">
                        <span class="{{ $label }}">Naskah final untuk disunting</span><br>
                        <span class="text-muted">Berkas naskah tidak ditemukan.</span>
                    </div>
                @endif
            </div>
        </x-panel>

        <x-panel title="Hasil sunting" icon="file-pen">
            {{-- Status tugas --}}
            <div class="border-b border-line px-3 py-1.5 text-sm">
                @switch ($phase)
                    @case (\App\Models\Copyediting::PHASE_DRAFTING)
                        <span class="text-muted">Unggah hasil sunting, lalu kirim ke author.</span> @break
                    @case (\App\Models\Copyediting::PHASE_AWAITING_AUTHOR)
                        <span class="text-muted">Dikirim ke author {{ \App\Support\Wita::format($copyediting->sent_to_author_at) }}. Menunggu jawaban author.</span> @break
                    @case (\App\Models\Copyediting::PHASE_CORRECTING)
                        <span class="font-semibold text-warn">Author meminta perbaikan.</span> <span class="text-muted">Unggah berkas perbaikan, lalu kirim (sekali). Perbaikan diterima Section Editor dan dapat dilihat author.</span> @break
                    @case (\App\Models\Copyediting::PHASE_AWAITING_CLOSE)
                        <span class="text-muted">{{ $copyediting->author_response === 'approved' ? 'Author menyetujui hasil sunting.' : 'Perbaikan sudah dikirim.' }} Menunggu Section Editor menutup copyediting.</span> @break
                    @default
                        <span class="font-semibold text-ok">Copyediting selesai {{ \App\Support\Wita::format($copyediting->completed_at) }}.</span>
                @endswitch
            </div>

            @if ($correcting)
                <div class="border-b border-line p-3">
                    <x-comment-card :name="$submission->author->name" role="Author" tone="gold" :at="\App\Support\Wita::format($copyediting->author_responded_at)"><span class="block font-semibold text-warn">Meminta perbaikan</span>@if ($copyediting->author_response_notes){{ $copyediting->author_response_notes }}@endif</x-comment-card>
                </div>
            @endif

            {{-- Hasil sunting awal (draf, atau terkunci setelah dikirim ke author) dan berkas perbaikan --}}
            @if ($firstFiles->isNotEmpty() || $correctionFiles->isNotEmpty())
                <ul class="mx-3 mb-3 mt-2 divide-y divide-line overflow-hidden rounded-lg border border-line-strong bg-white">
                    @foreach ([
                        [$firstSent ? 'Dikirim ke author' : 'Berkas', $firstFiles, $firstSent, ! $firstSent],
                        ['Perbaikan', $correctionFiles, $copyediting->revision_sent_at !== null, $correcting],
                    ] as [$heading, $group, $locked, $deletable])
                        @foreach ($group as $file)
                            <li>
                                <x-file-card :name="$file->file_name" :url="route('journal.copyediting.files.download', [$journal, $submission, $file])"
                                             :caption="$file->version_number === $correctionVersion ? 'Copyediting · Perbaikan' : 'Copyediting · Hasil sunting'" :size="$size($file->file_size ?? 0)"
                                             :delete-action="$editable && $deletable && ! $locked ? route('journal.copyediting.files.destroy', [$journal, $submission, $file]) : null">
                                    @if ($locked)
                                        <x-badge tone="ok">Terkunci</x-badge>
                                    @endif
                                </x-file-card>
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            @endif

            @if ($files->isEmpty() && ! $editable)
                <p class="px-3 py-2 text-sm text-muted">Tidak ada berkas hasil sunting.</p>
            @endif

            @if ($editable)
                @if ($files->count() < $maxFiles)
                    <form method="POST" action="{{ route('journal.copyediting.files.store', [$journal, $submission]) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-2 border-b border-line px-3 py-2">
                        @csrf
                        <div class="flex-1 basis-56"><x-file-upload submit :max-size="20 * 1024 * 1024" name="file" :label="$correcting ? 'Unggah berkas perbaikan' : 'Unggah hasil sunting'" accept=".docx,.doc,.odt,.rtf,.pdf" /></div>
                        <p class="w-full text-xs text-muted">DOCX, DOC, ODT, RTF, atau PDF, maksimal 20 MB per berkas, hingga {{ $maxFiles }} berkas.</p>
                    </form>
                @endif

                @if ($correcting)
                    <form method="POST" action="{{ route('journal.copyediting.send-revision', [$journal, $submission]) }}" class="space-y-1.5 bg-sand/40 px-3 py-2" data-confirm="Kirim perbaikan ke Section Editor? Perbaikan hanya dapat dikirim satu kali.">
                        @csrf
                        <x-button type="submit" variant="gold" size="sm" :disabled="$correctionFiles->isEmpty()">Kirim perbaikan ke Section Editor</x-button>
                        @if ($correctionFiles->isEmpty())<p class="text-xs text-muted">Unggah minimal satu berkas perbaikan terlebih dahulu.</p>@endif
                    </form>
                @else
                    <form method="POST" action="{{ route('journal.copyediting.send', [$journal, $submission]) }}" class="space-y-1.5 bg-sand/40 px-3 py-2" data-confirm="Kirim hasil sunting ke author? Berkas tidak dapat diubah setelah dikirim.">
                        @csrf
                        <x-textarea size="sm" name="copyeditor_notes" label="Catatan untuk author (opsional)" rows="2" maxlength="5000" :value="old('copyeditor_notes')" hint="Jelaskan perubahan besar agar author mudah memeriksanya." />
                        <x-button type="submit" variant="gold" size="sm" :disabled="$files->isEmpty()">Kirim ke author</x-button>
                        @if ($files->isEmpty())<p class="text-xs text-muted">Unggah minimal satu berkas hasil sunting terlebih dahulu.</p>@endif
                    </form>
                @endif
            @elseif ($copyediting->copyeditor_notes)
                <div class="px-3 py-2 text-sm">
                    <x-comment-card :name="$copyediting->copyeditor?->name ?? 'Copy Editor'" role="Copy Editor" tone="info" :at="$copyediting->sent_to_author_at ? \App\Support\Wita::format($copyediting->sent_to_author_at) : null">{{ $copyediting->copyeditor_notes }}</x-comment-card>
                </div>
            @endif
        </x-panel>
    </div>
</x-layouts.app>
