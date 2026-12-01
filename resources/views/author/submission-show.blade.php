{{-- author/submission-show.blade.php -- Detail naskah untuk author. Hanya baca; draft punya tombol lanjutkan. --}}
@php
    $row   = 'grid gap-0.5 px-4 py-2 text-sm sm:grid-cols-4';
    $size  = \App\Support\FileSize::format(...);
    $statusLabel = fn (?string $value) => \App\Enums\SubmissionStatus::tryFrom((string) $value)?->label() ?? $value;
@endphp

<x-layouts.app :title="$submission->display_id" heading="Naskah">
    <x-slot:actions>
        <x-button size="sm" :href="route('submissions.index')">&larr; Naskah</x-button>
    </x-slot:actions>

    <div x-data="{ historyOpen: false }">

    <x-progress-tracker :submission="$submission" class="mb-4" />

    <div class="mb-4 flex flex-wrap items-center gap-x-3 gap-y-2">
        <x-submission-id :id="$submission->id" />
        <x-status-badge :status="$submission->status->value" />
        <x-button type="button" variant="outline" size="sm" class="ml-auto" x-on:click="historyOpen = true"><x-icon name="history" class="h-3.5 w-3.5" /> Riwayat <span class="rounded-full bg-sand px-1.5 text-3xs font-bold text-ink-soft">{{ $history->count() }}</span></x-button>
        <h2 class="order-last w-full text-xl font-bold tracking-tight text-ink">{{ $submission->display_title }}</h2>
    </div>

    <x-panel class="sticky top-24 z-20 mb-stack" x-data="{ stuck: false }" x-init="stuck = $el.getBoundingClientRect().top <= 97" x-on:scroll.window.passive="stuck = $el.getBoundingClientRect().top <= 97"
             x-bind:class="stuck && 'shadow-sticky!'">
        @php
            $copyeditFiles = $copyedit['files'] ?? collect();
            $galleyFiles   = $proof['files'] ?? collect();
            $revisionFiles = $revisions->flatMap(fn ($rev) => $rev->files->map(fn ($f) => [$rev, $f]));
            $fileTotal     = $files->count() + $revisionFiles->count() + $copyeditFiles->count() + $galleyFiles->count();
        @endphp
        <div class="p-4" x-data="{ open: false }">
            @if ($fileTotal === 0)
                <p class="text-xs text-muted">Belum ada submission.</p>
            @else
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs text-muted">{{ $fileTotal }} submission</p>
                    <button type="button" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gold-dark hover:underline" x-on:click="open = ! open" x-bind:aria-expanded="open">
                        <span x-show="! open">Lihat submission</span>
                        <span x-show="open" x-cloak>Sembunyikan submission</span>
                        <x-icon name="chevron-down" class="h-3.5 w-3.5 transition" x-bind:class="open && 'rotate-180'" />
                    </button>
                </div>
                <ul x-show="open" x-cloak class="mt-2 max-h-72 divide-y divide-line overflow-y-auto rounded-lg border border-line-strong bg-white">
                    @foreach ($files as $file)
                        <li><x-file-card :name="$file->file_name" :url="route('submissions.files.download', [$submission, $file])"
                                         :caption="$file->file_type === $manuscript ? 'Naskah utama' : 'Berkas pendukung'" :size="$size($file->file_size ?? 0)" /></li>
                    @endforeach
                    @foreach ($revisionFiles as [$rev, $file])
                        <li><x-file-card :name="$file->file_name" :url="route('submissions.files.download', [$submission, $file])"
                                         :caption="$file->revisionLabel().' ke-'.$rev->revision_number" :size="$size($file->file_size ?? 0)" /></li>
                    @endforeach
                    @foreach ($copyeditFiles as $file)
                        <li><x-file-card :name="$file->file_name" :url="route('submissions.copyedit-files.download', [$submission, $file])"
                                         :caption="$file->version_number === \App\Models\SubmissionFile::COPYEDIT_CORRECTION_VERSION ? 'Copyediting · Perbaikan' : 'Copyediting · Hasil sunting'" :size="$size($file->file_size ?? 0)" /></li>
                    @endforeach
                    @foreach ($galleyFiles as $galley)
                        <li><x-file-card :name="$galley->file_name" :url="route('submissions.proof-files.download', [$submission, $galley])"
                                         :caption="'Galley · '.$galley->label" :size="$size($galley->file_size ?? 0)" /></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-panel>

    @if ($fix)
        @include('author.partials.fix-panel')
    @endif

    @php
        $tabs = array_filter([
            'keputusan'   => $screeningRejection || $decisions->isNotEmpty() ? ['label' => 'Keputusan', 'icon' => 'messages-square'] : null,
            'copyediting' => $copyedit ? ['label' => 'Copyediting', 'icon' => 'file-pen'] : null,
            'galley'      => $proof ? ['label' => 'Pemeriksaan galley', 'icon' => 'file-text'] : null,
        ]);
        $tabNeedsAnswer = [
            'keputusan'   => (bool) ($canRevise && $activeRevision),
            'copyediting' => (bool) ($copyedit['canAnswer'] ?? false),
            'galley'      => (bool) ($proof['canAnswer'] ?? false),
        ];
        $defaultTab = collect($tabs)->keys()->first(fn ($key) => $tabNeedsAnswer[$key]) ?? collect($tabs)->keys()->last();
    @endphp
    @if (count($tabs) > 0)
        <section class="mb-6" aria-label="Tahap naskah"
                 x-data="{ tab: '{{ $defaultTab }}', keys: @js(array_keys($tabs)),
                           init() { const hit = location.hash.replace('#', ''); if (this.keys.includes(hit)) { this.tab = hit; } },
                           pick(key) { this.tab = key; history.replaceState(null, '', '#' + key); } }">
            <div role="tablist" aria-label="Tahap naskah" class="mb-3 flex gap-1 overflow-x-auto overflow-y-hidden border-b border-line-strong">
                @foreach ($tabs as $key => $tab)
                    <button type="button" role="tab" x-on:click="pick('{{ $key }}')" x-bind:aria-selected="tab === '{{ $key }}'"
                            x-bind:class="tab === '{{ $key }}' ? 'border-gold bg-white text-ink' : 'border-transparent text-muted hover:text-ink'"
                            class="flex items-center gap-1.5 whitespace-nowrap rounded-t-lg border-b-2 px-3 py-2 text-xs font-semibold transition">
                        <x-icon :name="$tab['icon']" class="h-3.5 w-3.5" /> {{ $tab['label'] }}
                        @if ($tabNeedsAnswer[$key])
                            <span class="h-1.5 w-1.5 rounded-full bg-gold" aria-label="Perlu tindakan Anda"></span>
                        @endif
                    </button>
                @endforeach
            </div>

            @if (isset($tabs['keputusan']))
                <div x-show="tab === 'keputusan'" @if ($defaultTab !== 'keputusan') x-cloak @endif>
                    @if ($screeningRejection)
                        <x-panel class="mb-stack" title="Keputusan editor" subtitle="Naskah ditolak pada tahap screening (desk reject).">
                            <p class="whitespace-pre-line p-panel text-sm text-ink">{{ $screeningRejection }}</p>
                        </x-panel>
                    @endif
                    @include('author.partials.decision-letters')
                </div>
            @endif

            @if (isset($tabs['copyediting']))
                <div x-show="tab === 'copyediting'" @if ($defaultTab !== 'copyediting') x-cloak @endif>@include('author.partials.copyediting')</div>
            @endif

            @if (isset($tabs['galley']))
                <div x-show="tab === 'galley'" @if ($defaultTab !== 'galley') x-cloak @endif>@include('author.partials.proofing')</div>
            @endif
        </section>
    @endif

    @if ($submission->isDraft())
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line-strong bg-white px-5 py-4 shadow-card">
            <div class="flex min-w-0 items-center gap-3">
                <span class="h-6 w-1 shrink-0 rounded-full bg-gold" aria-hidden="true"></span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-ink">Draft belum dikirim</h2>
                    <p class="mt-0.5 text-xs text-muted">Lanjutkan pengisian di langkah yang belum lengkap, lalu kirim naskah.</p>
                </div>
            </div>
            <x-button variant="gold" :href="route($submission->resumeRoute(), $submission)">Lanjutkan</x-button>
        </div>
    @endif

    @can('withdraw', $submission)
        <div class="mb-4" x-data="{ open: {{ $errors->has('reason') ? 'true' : 'false' }} }" x-on:keydown.escape.window="open = false">
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-line-strong bg-white px-4 py-3 shadow-card">
                <div>
                    <h3 class="text-sm font-bold tracking-tight text-ink">Tarik naskah</h3>
                    <p class="mt-0.5 text-2xs text-muted">Naskah dapat ditarik selama belum diterima untuk penyuntingan. Setelah ditarik, naskah tidak diproses lagi.</p>
                </div>
                <x-button type="button" variant="outline" size="sm" x-on:click="open = true">Tarik naskah</x-button>
            </div>

            <div x-show="open" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="withdraw-modal-title">
                <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="open" x-transition.opacity.duration.150ms x-on:click="open = false" aria-hidden="true"></div>

                <form method="POST" action="{{ route('submissions.withdraw', $submission) }}"
                      data-confirm="Tarik naskah ini? Tindakan ini tidak dapat dibatalkan."
                      x-show="open" x-transition.duration.150ms
                      class="relative flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-xl border border-line-strong bg-white shadow-pop">
                    @csrf

                    <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                        <h2 id="withdraw-modal-title" class="text-sm font-bold tracking-tight text-ink">Tarik naskah</h2>
                        <button type="button" class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-ink" x-on:click="open = false" aria-label="Tutup"><x-icon name="x" class="h-5 w-5" /></button>
                    </header>

                    <div class="space-y-4 overflow-y-auto px-5 py-4 text-sm">
                        <x-alert type="warning">Naskah yang ditarik tidak diproses lagi dan tindakan ini tidak dapat dibatalkan.</x-alert>
                        <x-textarea name="reason" label="Alasan penarikan (opsional)" rows="3" maxlength="1000" />
                    </div>

                    <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
                        <x-button type="button" variant="outline" size="sm" x-on:click="open = false">Batal</x-button>
                        <x-button type="submit" variant="danger" size="sm">Tarik naskah</x-button>
                    </footer>
                </form>
            </div>
        </div>
    @endcan

    @can('delete', $submission)
        <form method="POST" action="{{ route('submissions.destroy', $submission) }}"
              data-confirm="Hapus draft ini beserta semua berkasnya secara permanen?"
              class="mb-6 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-line-strong bg-white px-4 py-3 shadow-card">
            @csrf
            @method('DELETE')
            <div>
                <h3 class="text-sm font-bold tracking-tight text-ink">Hapus draft</h3>
                <p class="mt-0.5 max-w-xl text-2xs text-muted">Draft dan semua berkas yang sudah diunggah dihapus permanen. Untuk pindah jurnal, hapus draft lalu mulai yang baru.</p>
            </div>
            <x-button type="submit" variant="outline" size="icon" :spin="false" title="Hapus draft" aria-label="Hapus draft">
                <x-icon name="trash" class="h-4 w-4 text-bad" />
            </x-button>
        </form>
    @endcan

    <div class="grid items-start gap-6">
        <div class="space-y-stack">
            <x-panel title="Metadata">
                <div class="space-y-3 p-panel-dense">
                    <dl class="divide-y divide-line overflow-hidden rounded-lg border border-line-strong">
                        <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Jurnal</dt><dd class="sm:col-span-3">{{ $submission->journal->name }}</dd></div>
                        <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Seksi</dt><dd class="sm:col-span-3">{{ $submission->section->name }}</dd></div>
                        <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Jenis naskah</dt><dd class="sm:col-span-3">{{ $submission->manuscriptType->name }}</dd></div>
                        <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Dikirim</dt><dd class="sm:col-span-3">{{ \App\Support\Wita::format($submission->submitted_at) ?? 'Belum dikirim' }}</dd></div>
                    </dl>
                    <dl class="divide-y divide-line overflow-hidden rounded-lg border border-line-strong">
                        <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Judul</dt><dd class="font-semibold sm:col-span-3">{{ trim($submission->prefix.' '.$submission->display_title) }}</dd></div>
                        @if ($submission->subtitle)
                            <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Subjudul</dt><dd class="sm:col-span-3">{{ $submission->subtitle }}</dd></div>
                        @endif
                        <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Abstrak</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $submission->abstract ?: '-' }}</dd></div>
                        <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Kata kunci</dt><dd class="sm:col-span-3">{{ implode(', ', $submission->keywords ?? []) ?: '-' }}</dd></div>
                        @if ($submission->comments_for_editor)
                            <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Komentar untuk editor</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $submission->comments_for_editor }}</dd></div>
                        @endif
                    </dl>
                </div>
            </x-panel>

            <x-panel title="Penulis">
                @if ($submission->contributors->isEmpty())
                    <p class="px-4 py-3 text-sm text-muted">Belum ada penulis tercatat.</p>
                @else
                    <ol class="divide-y divide-line">
                        @foreach ($submission->contributors as $contributor)
                            <li class="px-4 py-2 text-sm">
                                <span class="font-semibold text-ink">{{ $loop->iteration }}. {{ $contributor->author_name }}</span>
                                @if ($contributor->is_corresponding) <x-badge tone="gold">Korespondensi</x-badge> @endif
                                <span class="block text-xs text-muted">{{ collect([$contributor->email, $contributor->affiliation, $countries[$contributor->country] ?? null])->filter()->implode(' · ') }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-panel>
        </div>

    </div>

    <x-side-panel model="historyOpen" title="Riwayat naskah" readonly width="max-w-md">
        @if ($history->isEmpty())
            <p class="text-sm text-muted">Belum ada riwayat.</p>
        @else
            <ol>
                @foreach ($history->reverse() as $log)
                    <li class="relative pb-4 pl-6 last:pb-0">
                        @unless ($loop->last)
                            <span class="absolute bottom-0 left-1.25 top-3 w-px bg-line-strong" aria-hidden="true"></span>
                        @endunless
                        <span class="absolute left-0 top-1.5 h-2.75 w-2.75 rounded-full {{ ($log->from_status || $log->to_status) ? 'bg-gold' : 'bg-info' }}" aria-hidden="true"></span>
                        <p class="text-sm font-bold text-ink">{{ $historyLabels[$log->action] }}</p>
                        @if ($log->from_status || $log->to_status)
                            <p class="text-sm text-ink-soft">{{ $statusLabel($log->from_status) }} &rarr; {{ $statusLabel($log->to_status) }}</p>
                        @endif
                        @if ($log->description && in_array($log->action, $ownActions, true))
                            <p class="whitespace-pre-line text-sm text-ink-soft">{{ $log->description }}</p>
                        @endif
                        <p class="text-sm text-muted">{{ \App\Support\Wita::format($log->created_at) }}</p>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-side-panel>
    </div>
</x-layouts.app>
