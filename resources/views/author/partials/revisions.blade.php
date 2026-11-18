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
                <ul class="divide-y divide-line overflow-hidden rounded-lg border border-line-strong bg-white">
                    @foreach ($sent->files as $file)
                        <li><x-file-card :name="$file->file_name" :url="route('submissions.files.download', [$submission, $file])"
                                         :caption="$file->revisionLabel()" :size="\App\Support\FileSize::format($file->file_size)" /></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endforeach
