{{-- author/partials/revisions.blade.php -- Revisi yang sudah dikirim author (baca-saja), ringkas dengan "Lihat detail". --}}
@foreach ($revisions as $sent)
    <section x-data="{ open: false }" class="mb-4 overflow-hidden rounded-lg border border-dashed border-info/50 bg-info-soft/30">
        <header class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5">
            <div class="min-w-0">
                <h2 class="text-sm font-bold tracking-tight text-ink">Revisi ke-{{ $sent->revision_number }}</h2>
                @if ($sent->submitted_at)
                    <p class="text-[0.6875rem] text-muted">Dikirim {{ \App\Support\Wita::format($sent->submitted_at) }}</p>
                @endif
            </div>
            <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[0.6875rem] font-semibold text-ink transition hover:bg-white/70">
                <span x-text="open ? 'Sembunyikan' : 'Lihat detail'">Lihat detail</span>
                <x-icon name="chevron-down" class="h-3 w-3 transition-transform" x-bind:class="open && 'rotate-180'" />
            </button>
        </header>
        <div x-show="open" x-cloak class="space-y-3 border-t border-info/20 p-4 text-xs">
            <div>
                <h3 class="mb-0.5 text-[0.625rem] font-bold uppercase tracking-wide text-ink/70">Balasan untuk reviewer</h3>
                <p class="whitespace-pre-line text-ink/90">{{ $sent->author_response }}</p>
            </div>
            @if ($sent->files->isNotEmpty())
                <ul class="space-y-1.5 border-t border-line pt-3">
                    @foreach ($sent->files as $file)
                        @php
                            $fileUrl  = route('submissions.files.download', [$submission, $file]);
                            $fileSize = ($file->file_size ?? 0) >= 1048576
                                ? number_format($file->file_size / 1048576, 1, ',', '.').' MB'
                                : number_format(max($file->file_size ?? 0, 1024) / 1024, 0, ',', '.').' KB';
                        @endphp
                        <li class="flex items-center gap-2.5 rounded-lg border border-l-4 border-line-strong border-l-ok bg-white px-2.5 py-1.5">
                            <span class="min-w-0 flex-1">
                                <a href="{{ $fileUrl }}" class="block truncate text-sm font-semibold text-ink underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                                <span class="block text-xs text-muted">{{ $file->revisionLabel() }}</span>
                            </span>
                            <span class="shrink-0 text-xs text-muted">{{ $fileSize }}</span>
                            <a href="{{ $fileUrl }}" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-line-strong text-ink transition hover:bg-sand" title="Unduh {{ $file->file_name }}" aria-label="Unduh {{ $file->file_name }}"><x-icon name="download" class="h-4 w-4" /></a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endforeach
