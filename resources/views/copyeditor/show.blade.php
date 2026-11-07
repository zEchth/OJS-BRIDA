{{-- copyeditor/show.blade.php -- Tugas copyediting satu naskah: unduh naskah final, unggah hasil sunting, kirim ke author. --}}
@php
    $size = fn ($bytes) => $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.').' MB' : number_format(max($bytes, 1024) / 1024, 0, ',', '.').' KB';
    $sent = $copyediting->sent_to_author_at !== null;
    $label = 'text-[10px] font-semibold uppercase tracking-wide text-muted';
@endphp
<x-layouts.app :title="$submission->display_id" heading="Tugas Copyediting">
    <x-slot:actions>
        <x-button variant="outline" size="sm" :href="route('journal.copyediting.index', $journal)">&larr; Penugasan</x-button>
    </x-slot:actions>

    <div class="mb-3 flex flex-wrap items-center gap-x-3 gap-y-2">
        <x-submission-id :id="$submission->id" />
        <x-status-badge :status="$submission->status->value" />
        <h2 class="order-last w-full text-lg font-bold tracking-tight text-ink">{{ $submission->display_title }}</h2>
    </div>

    @if ($errors->has('copyedit'))
        <x-alert type="error" class="mb-4">{{ $errors->first('copyedit') }}</x-alert>
    @endif

    <div class="grid items-start gap-3 xl:grid-cols-3">
        <div class="space-y-3 xl:col-span-2">
            <x-panel title="Naskah dan penugasan" icon="file-text">
                <div class="space-y-2 px-3 py-2.5 text-xs">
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
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-line px-2.5 py-1.5">
                        <span>
                            <span class="{{ $label }}">Naskah final untuk disunting</span><br>
                            @if ($manuscript)
                                <span class="font-semibold text-ink">{{ $manuscript->file_name }}</span>
                            @else
                                <span class="text-muted">Berkas naskah tidak ditemukan.</span>
                            @endif
                        </span>
                        @if ($manuscript)
                            <x-button variant="outline" size="xs" :href="route('journal.copyediting.files.download', [$journal, $submission, $manuscript])"><x-icon name="download" class="h-3.5 w-3.5" /> Unduh</x-button>
                        @endif
                    </div>
                </div>
            </x-panel>

            <x-panel title="Hasil sunting" icon="file-pen">
                @if ($files->isNotEmpty())
                    <ul class="divide-y divide-line border-b border-line">
                        @foreach ($files as $file)
                            <li class="flex items-center justify-between gap-3 px-3 py-1.5 text-xs">
                                <a href="{{ route('journal.copyediting.files.download', [$journal, $submission, $file]) }}" class="min-w-0 truncate font-semibold text-ink underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                                <span class="flex shrink-0 items-center gap-3 text-muted">
                                    {{ $size($file->file_size) }}
                                    @if ($canEdit)
                                        <form method="POST" action="{{ route('journal.copyediting.files.destroy', [$journal, $submission, $file]) }}" data-confirm="Hapus berkas ini?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-semibold text-bad hover:underline">Hapus</button>
                                        </form>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @elseif (! $canEdit)
                    <p class="px-3 py-2.5 text-xs text-muted">Tidak ada berkas hasil sunting.</p>
                @endif

                @if ($canEdit)
                    @if ($files->count() < $maxFiles)
                        <form method="POST" action="{{ route('journal.copyediting.files.store', [$journal, $submission]) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-2 border-b border-line px-3 py-2.5">
                            @csrf
                            <div class="flex-1 basis-56"><x-file-field name="file" label="Unggah hasil sunting" accept=".docx,.doc,.odt,.rtf,.pdf" /></div>
                            <x-button type="submit" variant="outline" size="sm">Unggah</x-button>
                            <p class="w-full text-[11px] text-muted">DOCX, DOC, ODT, RTF, atau PDF, maksimal 20 MB per berkas, hingga {{ $maxFiles }} berkas.</p>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('journal.copyediting.send', [$journal, $submission]) }}" class="space-y-2 bg-sand/40 px-3 py-2.5" data-confirm="Kirim hasil sunting ke author? Berkas tidak dapat diubah setelah dikirim.">
                        @csrf
                        <x-textarea size="sm" name="copyeditor_notes" label="Catatan untuk author (opsional)" rows="2" maxlength="5000" :value="old('copyeditor_notes')" hint="Jelaskan perubahan besar agar author mudah memeriksanya." />
                        <x-button type="submit" variant="gold" size="sm" :disabled="$files->isEmpty()">Kirim ke author</x-button>
                        @if ($files->isEmpty())<p class="text-[11px] text-muted">Unggah minimal satu berkas hasil sunting terlebih dahulu.</p>@endif
                    </form>
                @elseif ($sent)
                    <div class="space-y-1 px-3 py-2.5 text-xs">
                        <p class="flex items-center gap-1.5 text-muted"><x-icon name="lock" class="h-3.5 w-3.5" /> Dikirim ke author {{ \App\Support\Wita::format($copyediting->sent_to_author_at) }}. Berkas tidak dapat diubah.</p>
                        @if ($copyediting->copyeditor_notes)
                            <div class="rounded-md bg-sand/70 px-2.5 py-1.5"><p class="{{ $label }}">Catatan Anda untuk author</p><p class="whitespace-pre-line text-ink/80">{{ $copyediting->copyeditor_notes }}</p></div>
                        @endif
                    </div>
                @endif
            </x-panel>
        </div>
    </div>
</x-layouts.app>
