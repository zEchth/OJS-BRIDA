{{-- editorial/submission-show.blade.php -- Detail naskah untuk EIC (hanya baca; aksi keputusan di tiket berikutnya). --}}
@php
    $row   = 'grid gap-0.5 px-4 py-2 text-sm sm:grid-cols-4';
    $size  = \App\Support\FileSize::format(...);
    $statusLabel = fn (?string $value) => \App\Enums\SubmissionStatus::tryFrom((string) $value)?->label() ?? $value;
    $snapshot = collect($submission->requirements_snapshot ?? []);
@endphp

<x-layouts.app :title="$submission->display_id" :heading="$heading ?? 'Screening'">
    <x-slot:actions>
        <x-button size="sm" :href="$backUrl ?? route('journal.editorial.screening', $journal)">&larr; {{ $backLabel ?? 'Screening' }}</x-button>
    </x-slot:actions>

    <div x-data="{ historyOpen: false }">

    <x-progress-tracker :submission="$submission" class="mb-4" />

    <div class="mb-4 flex flex-wrap items-center gap-x-3 gap-y-2">
        <x-submission-id :id="$submission->id" />
        <x-status-badge :status="$submission->status->value" />
        @if ($ready ?? false)
            <x-badge tone="ok">Siap dievaluasi</x-badge>
        @endif
        @php
            $stageStatus   = $submission->status->value;
            $extendTarget  = match (true) {
                $stageStatus === 'revision_required' => 'revision',
                $stageStatus === 'in_production'     => 'production',
                $stageStatus === 'in_copyediting' && in_array($submission->copyediting?->status, ['assigned', 'in_progress'], true) => 'copyediting',
                default => null,
            };
        @endphp
        <span class="ml-auto flex flex-wrap items-center justify-end gap-2 text-xs">
            @if ($submission->due_at && $extendTarget)
                @include('editorial.partials.extend-deadline', [
                    'target'  => $extendTarget,
                    'current' => $extendTarget === 'revision' ? ($submission->revisions->firstWhere('status', 'awaiting_author')?->due_date ?? $submission->due_at) : $submission->due_at,
                    'label'   => ['revision' => 'revisi', 'production' => 'production', 'copyediting' => 'copyediting'][$extendTarget],
                    'review'  => null,
                ])
            @endif
            <span class="font-semibold text-ink-soft">Tenggat tahap</span>
            <x-due-badge :at="$submission->due_at" />
            <x-button type="button" variant="outline" size="sm" x-on:click="historyOpen = true"><x-icon name="history" class="h-3.5 w-3.5" /> Riwayat <span class="rounded-full bg-sand px-1.5 text-3xs font-bold text-ink-soft">{{ $history->count() }}</span></x-button>
            @if ($canTerminate ?? false)
                <span class="contents"
                      x-data="{ terminateOpen: {{ $errors->hasAny(['termination', 'termination_reason']) ? 'true' : 'false' }} }"
                      x-on:keydown.escape.window="terminateOpen = false">
                    <x-button type="button" variant="danger" size="sm" x-on:click="terminateOpen = true">Hentikan naskah</x-button>

                    <x-form-modal model="terminateOpen" title="Hentikan naskah" :action="route('journal.editorial.submissions.terminate', [$journal, $submission])"
                                  submit="Hentikan naskah" variant="danger"
                                  confirm="Hentikan naskah ini? Naskah dikeluarkan dari edisi dan tugas copyediting dibatalkan. Tindakan ini tidak dapat dibatalkan.">
                        <x-termination-guidance />
                        <x-textarea size="compact" name="termination_reason" label="Alasan penghentian" required rows="4" maxlength="2000" :value="old('termination_reason')" hint="Alasan ini dicatat di riwayat dan dikirim ke author." />
                    </x-form-modal>
                </span>
            @endif
        </span>
        <h2 class="order-last w-full text-xl font-bold tracking-tight text-ink">{{ $submission->display_title }}</h2>
    </div>

    <x-panel class="sticky top-24 z-20 mb-stack" x-data="{ stuck: false }"
             x-init="stuck = $el.getBoundingClientRect().top <= 97; new ResizeObserver(() => document.documentElement.style.setProperty('--sticky-file-bar', $el.offsetHeight + 'px')).observe($el)"
             x-on:scroll.window.passive="stuck = $el.getBoundingClientRect().top <= 97"
             x-bind:class="stuck && 'shadow-sticky!'">
        @php $revisionFiles = isset($revisions) ? $revisions->flatMap(fn ($rev) => $rev->files->map(fn ($f) => [$rev, $f])) : collect(); @endphp
        @php
            $copyeditFiles = ($copyeditingPanel ?? null)['files'] ?? collect();
            $galleyFiles   = ($productionPanel ?? null)['files'] ?? collect();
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
                        <li>
                            <x-file-card class="flex-wrap" :name="$file->file_name" :url="route($downloadRoute ?? 'journal.editorial.submissions.files.download', [$journal, $submission, $file])"
                                         :caption="$file->file_type === $manuscript ? 'Naskah utama' : 'Berkas pendukung'" :size="$size($file->file_size ?? 0)">
                                @include('editorial.partials.reviewer-visibility')
                            </x-file-card>
                        </li>
                    @endforeach
                    @foreach ($revisionFiles as [$rev, $file])
                        <li><x-file-card class="flex-wrap" :name="$file->file_name" :url="route($downloadRoute ?? 'journal.editorial.submissions.files.download', [$journal, $submission, $file])"
                                         :caption="$file->revisionLabel().' ke-'.$rev->revision_number" :size="$size($file->file_size ?? 0)">
                            @include('editorial.partials.reviewer-visibility')
                        </x-file-card></li>
                    @endforeach
                    @foreach ($copyeditFiles as $file)
                        <li><x-file-card :name="$file->file_name" :url="route('journal.editorial.copyediting.files.download', [$journal, $submission, $file])"
                                         :caption="$file->version_number === \App\Models\SubmissionFile::COPYEDIT_CORRECTION_VERSION ? 'Copyediting · Perbaikan' : 'Copyediting · Hasil sunting'" :size="$size($file->file_size ?? 0)" /></li>
                    @endforeach
                    @foreach ($galleyFiles as $galley)
                        <li><x-file-card :name="$galley->file_name" :url="route('journal.editorial.production.galleys.download', [$journal, $submission, $galley])"
                                         :caption="'Galley · '.$galley->label" :size="$size($galley->file_size ?? 0)" /></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-panel>

    @if ($errors->has('review') || $errors->has('reviewer_id'))
        <x-alert type="error" class="mb-6">{{ $errors->first('review') ?: $errors->first('reviewer_id') }}</x-alert>
    @endif
    @if ($errors->has('screening'))
        <x-alert type="error" class="mb-6">{{ $errors->first('screening') }}</x-alert>
    @endif

    @if (! $conflict && $submission->listsAsCoauthor(auth()->user()))
        <x-alert type="warning" class="mb-6">Email Anda tercantum sebagai co-author naskah ini menurut data yang diisi author. Bila Anda memang ikut menulisnya, jangan memproses naskah ini dan minta EIC lain menanganinya.</x-alert>
    @endif

    @if ($conflict)
        <x-alert type="warning" class="mb-6">Anda adalah penulis naskah ini sehingga tidak dapat memutuskannya dan tidak dapat melihat data review (identitas reviewer, komentar, rekomendasi). EIC lain harus memprosesnya.</x-alert>
    @elseif ($canScreen || ($awaitingFix ?? false))
        <div class="mb-6"
             x-data="{ returnOpen: {{ $errors->hasAny(['fix_comments', 'fix_notes']) ? 'true' : 'false' }}, forwardOpen: {{ $errors->hasAny(['section_editor_id', 'internal_notes', 'confirm_anonymized', 'forward_supplementary_ids', 'forward_supplementary_ids.*']) ? 'true' : 'false' }}, rejectOpen: {{ $errors->hasAny(['comments_to_author', 'reject_notes']) ? 'true' : 'false' }} }"
             x-on:keydown.escape.window="forwardOpen = false; rejectOpen = false; returnOpen = false">
            <div class="flex flex-col gap-4 rounded-xl border border-gold/50 bg-white px-5 py-4 shadow-card xl:flex-row xl:items-center xl:justify-between">
                <div class="flex min-w-0 items-center gap-3 xl:flex-1">
                    <span class="h-6 w-1 shrink-0 rounded-full bg-gold" aria-hidden="true"></span>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold tracking-tight text-ink">{{ $canScreen ? 'Keputusan screening' : 'Menunggu perbaikan author' }}</h2>
                        @unless ($canScreen)
                            <p class="mt-0.5 text-xs text-muted">Naskah kembali ke antrean screening setelah author mengirim ulang. Bila tidak kunjung diperbaiki, naskah bisa ditolak.</p>
                        @endunless
                    </div>
                </div>
                {{-- Tombol di kanan, aksi utama paling ujung; di ponsel ditumpuk selebar kartu dengan aksi utama di atas --}}
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:flex-wrap sm:justify-end xl:shrink-0">
                    <x-button type="button" variant="danger" x-on:click="rejectOpen = true">Tolak naskah</x-button>
                    @if ($canScreen)
                        <x-button type="button" variant="outline" x-on:click="returnOpen = true">Kembalikan untuk diperbaiki</x-button>
                        <x-button type="button" variant="gold" x-on:click="forwardOpen = true">Teruskan ke review</x-button>
                    @endif
                </div>
            </div>

            @if ($canScreen)
                <div x-show="forwardOpen" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="forward-modal-title">
                    <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="forwardOpen" x-transition.opacity.duration.150ms x-on:click="forwardOpen = false" aria-hidden="true"></div>

                    <div x-show="forwardOpen" x-transition.duration.150ms class="relative flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-xl border border-line-strong bg-white shadow-pop">
                        <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                            <h2 id="forward-modal-title" class="text-sm font-bold tracking-tight text-ink">Teruskan ke review</h2>
                            <button type="button" class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-ink" x-on:click="forwardOpen = false" aria-label="Tutup"><x-icon name="x" class="h-5 w-5" /></button>
                        </header>

                        @if ($candidates->isEmpty())
                            <div class="px-5 py-4">
                                <x-alert type="warning">Seksi ini belum punya Section Editor aktif. Minta Admin Jurnal menambahkannya di Seksi &amp; Jenis Naskah sebelum naskah dapat diteruskan.</x-alert>
                            </div>
                        @else
                            <form method="POST" action="{{ route('journal.editorial.submissions.send-to-review', [$journal, $submission]) }}"
                                  data-confirm="Teruskan naskah ini ke review? Section Editor yang dipilih akan ditugaskan." data-confirm-title="Teruskan ke review" data-confirm-ok="Ya, teruskan" data-confirm-tone="gold"
                                  class="flex min-h-0 flex-col">
                                @csrf
                                <div class="space-y-4 overflow-y-auto px-5 py-4">
                                    <x-select size="compact" name="section_editor_id" label="Section Editor" required :options="$candidates->mapWithKeys(fn ($editor) => [$editor->id => $submission->staffCandidateLabel($editor)])->all()" :value="old('section_editor_id')" placeholder="Pilih Section Editor" />
                                    <x-textarea size="compact" name="internal_notes" label="Catatan internal (opsional, tidak terlihat author)" rows="3" maxlength="2000" :value="old('internal_notes')" />
                                    @php $supplements = $files->where('file_stage', \App\Models\SubmissionFile::STAGE_SUBMISSION)->where('file_type', \App\Models\SubmissionFile::TYPE_SUPPLEMENTARY); @endphp
                                    @if ($supplements->isNotEmpty())
                                        @include('editorial.partials.forward-supplementary', ['supplements' => $supplements])
                                    @endif
                                    <div>
                                        <x-checkbox name="confirm_anonymized" value="1" required :checked="(bool) old('confirm_anonymized')"
                                                    label="Saya sudah memeriksa bahwa berkas untuk reviewer tidak memuat identitas penulis."
                                                    description="Periksa isi, header, footer, dan properti dokumen." />
                                        @error('confirm_anonymized') <p class="mt-1 text-xs font-medium text-bad">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                                <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
                                    <x-button type="button" variant="outline" x-on:click="forwardOpen = false">Batal</x-button>
                                    <x-button type="submit" variant="gold">Teruskan ke review</x-button>
                                </footer>
                            </form>
                        @endif
                    </div>
                </div>

                <div x-show="returnOpen" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="return-modal-title">
                    <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="returnOpen" x-transition.opacity.duration.150ms x-on:click="returnOpen = false" aria-hidden="true"></div>

                    <div x-show="returnOpen" x-transition.duration.150ms class="relative flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-xl border border-line-strong bg-white shadow-pop">
                        <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                            <h2 id="return-modal-title" class="text-sm font-bold tracking-tight text-ink">Kembalikan untuk diperbaiki</h2>
                            <button type="button" class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-ink" x-on:click="returnOpen = false" aria-label="Tutup"><x-icon name="x" class="h-5 w-5" /></button>
                        </header>

                        <form method="POST" action="{{ route('journal.editorial.submissions.return-for-fix', [$journal, $submission]) }}"
                              data-confirm="Kembalikan naskah ini kepada author? Naskah keluar dari antrean screening sampai dikirim ulang." data-confirm-title="Kembalikan naskah" data-confirm-ok="Ya, kembalikan" data-confirm-tone="gold"
                              class="flex min-h-0 flex-col">
                            @csrf
                            <div class="space-y-4 overflow-y-auto px-5 py-4">
                                <x-textarea size="compact" name="fix_comments" label="Apa yang harus diperbaiki" required rows="4" maxlength="5000" :value="old('fix_comments')" hint="Catatan ini ditampilkan kepada author. Author hanya dapat mengubah berkas." />
                                <x-textarea size="compact" name="fix_notes" label="Catatan internal (opsional, tidak terlihat author)" rows="2" maxlength="2000" :value="old('fix_notes')" />
                            </div>
                            <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
                                <x-button type="button" variant="outline" x-on:click="returnOpen = false">Batal</x-button>
                                <x-button type="submit" variant="gold">Kembalikan naskah</x-button>
                            </footer>
                        </form>
                    </div>
                </div>
            @endif

            <div x-show="rejectOpen" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="reject-modal-title">
                <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="rejectOpen" x-transition.opacity.duration.150ms x-on:click="rejectOpen = false" aria-hidden="true"></div>

                <div x-show="rejectOpen" x-transition.duration.150ms class="relative flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-xl border border-line-strong bg-white shadow-pop">
                    <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                        <h2 id="reject-modal-title" class="text-sm font-bold tracking-tight text-ink">Tolak (desk reject)</h2>
                        <button type="button" class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-ink" x-on:click="rejectOpen = false" aria-label="Tutup"><x-icon name="x" class="h-5 w-5" /></button>
                    </header>

                    <form method="POST" action="{{ route('journal.editorial.submissions.desk-reject', [$journal, $submission]) }}"
                          data-confirm="Tolak naskah ini? Keputusan desk reject bersifat final dan tidak dapat dibatalkan." data-confirm-title="Tolak naskah" data-confirm-ok="Ya, tolak naskah"
                          class="flex min-h-0 flex-col">
                        @csrf
                        @if ($awaitingFix ?? false) <input type="hidden" name="awaiting_fix" value="1"> @endif
                        <div class="space-y-4 overflow-y-auto px-5 py-4">
                            <x-textarea size="compact" name="comments_to_author" label="Alasan untuk author" required rows="4" maxlength="5000" :value="old('comments_to_author')" hint="Alasan ini ditampilkan kepada author." />
                            <x-textarea size="compact" name="reject_notes" label="Catatan internal (opsional, tidak terlihat author)" rows="2" maxlength="2000" :value="old('reject_notes')" />
                        </div>
                        <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
                            <x-button type="button" variant="outline" x-on:click="rejectOpen = false">Batal</x-button>
                            <x-button type="submit" variant="danger">Tolak naskah</x-button>
                        </footer>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if (($returnNotes ?? collect())->isNotEmpty())
        <x-panel class="mb-stack" title="Riwayat pengembalian" subtitle="Naskah pernah dikembalikan agar author memperbaiki berkas.">
            <ol class="divide-y divide-line">
                @foreach ($returnNotes->reverse() as $return)
                    <li class="px-4 py-3 text-sm">
                        <p class="text-xs text-muted">{{ \App\Support\Wita::format($return->decided_at) }} · {{ $return->editor->name }}</p>
                        <p class="mt-1 whitespace-pre-line text-ink">{{ $return->comments_to_author }}</p>
                        @if ($return->internal_notes)
                            <p class="mt-1 whitespace-pre-line text-xs text-ink-soft"><span class="font-semibold">Catatan internal:</span> {{ $return->internal_notes }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </x-panel>
    @endif

    @if ($errors->has('termination') || $errors->has('termination_reason'))
        <x-alert type="error" class="mb-6">{{ $errors->first('termination') ?: $errors->first('termination_reason') }}</x-alert>
    @endif


    @php
        $hasRounds    = isset($rounds) && $rounds->isNotEmpty();
        $showInvite   = ($canManage ?? false);
        $showReview   = $hasRounds || $showInvite;
        $currentItem  = $hasRounds ? $rounds->firstWhere('isCurrent', true) : null;
        $wantsCheck   = ($canCheckRevision ?? false) && isset($revisions) && $revisions->isNotEmpty();
        $wantsDecide  = isset($decisions) && ($canDecide ?? false);
        $wantsRecomm  = ($canRecommend ?? false);
        $hasActions   = $wantsCheck || $wantsDecide || $wantsRecomm;
    @endphp

    @if ($hasActions)
        <h2 class="mb-1.5 text-xs font-bold uppercase tracking-wide text-gold-dark">Perlu tindakan Anda</h2>
        @if ($wantsRecomm) @include('editorial.partials.recommendation-form') @endif
        @if ($wantsCheck) @include('editorial.partials.revision-check-form') @endif
        @if ($wantsDecide) @include('editorial.partials.decision-form') @endif
    @endif

    @php
        $tabs = array_filter([
            'review'      => (($productionPanel ?? null) || ($copyeditingPanel ?? null)) && $showReview ? ['label' => 'Riwayat review', 'icon' => 'messages-square'] : null,
            'copyediting' => ($copyeditingPanel ?? null) ? ['label' => 'Copyediting', 'icon' => 'file-pen'] : null,
            'produksi'    => ($productionPanel ?? null) ? ['label' => 'Produksi', 'icon' => 'layers'] : null,
        ]);
        $defaultTab = array_key_last($tabs);
    @endphp
    @if (count($tabs) > 0)
        <section class="mb-6" aria-label="Proses naskah"
                 x-data="{ tab: '{{ $defaultTab }}', keys: @js(array_keys($tabs)),
                           init() { const hit = location.hash.replace('#', ''); if (this.keys.includes(hit)) { this.tab = hit; } },
                           pick(key) { this.tab = key; history.replaceState(null, '', '#' + key); } }">
            <div role="tablist" aria-label="Bagian proses" class="mb-3 flex gap-1 overflow-x-auto overflow-y-hidden border-b border-line-strong">
                @foreach ($tabs as $key => $tab)
                    <button type="button" role="tab" x-on:click="pick('{{ $key }}')" x-bind:aria-selected="tab === '{{ $key }}'"
                            x-bind:class="tab === '{{ $key }}' ? 'border-gold bg-white text-ink' : 'border-transparent text-muted hover:text-ink'"
                            class="flex items-center gap-1.5 whitespace-nowrap rounded-t-lg border-b-2 px-3 py-2 text-xs font-semibold transition">
                        <x-icon :name="$tab['icon']" class="h-3.5 w-3.5" /> {{ $tab['label'] }}
                    </button>
                @endforeach
            </div>

            @if (isset($tabs['produksi']))
                <div x-show="tab === 'produksi'" @if ($defaultTab !== 'produksi') x-cloak @endif>@include('editorial.partials.production-panel')</div>
            @endif
            @if (isset($tabs['copyediting']))
                <div x-show="tab === 'copyediting'" @if ($defaultTab !== 'copyediting') x-cloak @endif>@include('editorial.partials.copyediting-panel')</div>
            @endif
            @if (isset($tabs['review']))
                <div x-show="tab === 'review'" @if ($defaultTab !== 'review') x-cloak @endif>@include('editorial.partials.round-tabs')</div>
            @endif
        </section>
    @elseif ($showReview)
        @include('editorial.partials.round-tabs')
    @endif

    <div class="grid items-start gap-6">
        <div class="space-y-stack">
            <x-panel icon="file-text" title="Metadata">
                <div class="space-y-3 p-panel-dense">
                    <dl class="divide-y divide-line overflow-hidden rounded-lg border border-line-strong">
                        <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Author (pengirim)</dt><dd class="sm:col-span-3">{{ $submission->author->name }}<span class="block text-xs text-muted">{{ $submission->author->email }}</span></dd></div>
                        <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Seksi</dt><dd class="sm:col-span-3">{{ $submission->section->name }}</dd></div>
                        @if ($submission->sectionEditor)
                            <div class="{{ $row }}" x-data="{ reassignOpen: {{ $errors->has('section_editor_id') ? 'true' : 'false' }} }" x-on:keydown.escape.window="reassignOpen = false">
                                <dt class="font-semibold text-ink-soft">Section Editor</dt>
                                <dd class="flex flex-wrap items-center justify-between gap-2 sm:col-span-3">
                                    <span>{{ $submission->sectionEditor->name }}</span>
                                    @if (($sectionEditorCandidates ?? collect())->isNotEmpty())
                                        <x-button type="button" variant="outline" size="sm" x-on:click="reassignOpen = true">Ganti</x-button>
                                        <x-form-modal model="reassignOpen" title="Ganti Section Editor"
                                                      :action="route('journal.editorial.submissions.section-editor', [$journal, $submission])" submit="Ganti Section Editor"
                                                      confirm="Ganti Section Editor naskah ini? Section Editor sekarang kehilangan akses.">
                                            <p class="text-left text-xs text-muted">Saat ini: {{ $submission->sectionEditor->name }}. Review yang berjalan ditangani Section Editor baru.</p>
                                            <x-select size="compact" name="section_editor_id" label="Section Editor pengganti" required :options="$sectionEditorCandidates->mapWithKeys(fn ($editor) => [$editor->id => $submission->staffCandidateLabel($editor)])->all()" placeholder="Pilih Section Editor" />
                                        </x-form-modal>
                                    @elseif (isset($sectionEditorCandidates) && auth()->user()->can('reassignSectionEditor', $submission))
                                        <x-no-replacement-editor :journal="$journal" :submission="$submission" class="basis-full" />
                                    @endif
                                </dd>
                            </div>
                        @endif
                        <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Jenis naskah</dt><dd class="sm:col-span-3">{{ $submission->manuscriptType->name }}</dd></div>
                        <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Dikirim</dt><dd class="sm:col-span-3">{{ \App\Support\Wita::format($submission->submitted_at) ?? '-' }}</dd></div>
                    </dl>
                    <dl class="divide-y divide-line overflow-hidden rounded-lg border border-line-strong">
                        <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Judul</dt><dd class="font-semibold sm:col-span-3">{{ trim($submission->prefix.' '.$submission->display_title) }}</dd></div>
                        @if ($submission->subtitle)
                            <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Subjudul</dt><dd class="sm:col-span-3">{{ $submission->subtitle }}</dd></div>
                        @endif
                        <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Abstrak</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $submission->abstract ?: '-' }}</dd></div>
                        <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Kata kunci</dt><dd class="sm:col-span-3">{{ implode(', ', $submission->keywords ?? []) ?: '-' }}</dd></div>
                        <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Komentar untuk editor</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $submission->comments_for_editor ?: '-' }}</dd></div>
                    </dl>
                </div>
            </x-panel>

            <x-panel icon="users" title="Penulis">
                @if ($submission->contributors->isEmpty())
                    <p class="px-4 py-3 text-sm text-muted">Belum ada penulis tercatat.</p>
                @else
                    <ol class="divide-y divide-line">
                        @foreach ($submission->contributors as $contributor)
                            <li class="px-4 py-2 text-sm">
                                <span class="font-semibold text-ink">{{ $loop->iteration }}. {{ $contributor->author_name }}</span>
                                @if ($contributor->is_corresponding) <x-badge tone="gold">Korespondensi</x-badge> @endif
                                @if ($contributor->user_id === $submission->author_id) <x-badge tone="neutral">Pengirim</x-badge> @endif
                                <span class="block text-xs text-muted">{{ collect([$contributor->email, $contributor->affiliation, $countries[$contributor->country] ?? null, $contributor->orcid])->filter()->implode(' · ') }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-panel>

            <x-panel icon="clipboard-check" title="Persyaratan yang disetujui author" :meta="$submission->requirements_agreed_at ? 'Disetujui '.\App\Support\Wita::format($submission->requirements_agreed_at) : null">
                @if ($snapshot->isEmpty())
                    <p class="px-4 py-3 text-sm text-muted">Tidak ada butir persyaratan yang dicentang.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($snapshot as $item)
                            <li class="flex items-start gap-2 px-4 py-2 text-sm">
                                <x-icon name="check-circle" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-ok" />
                                <span>{{ $item['content'] ?? '' }} @if (! empty($item['is_required'])) <span class="text-xs text-muted">(wajib)</span> @endif</span>
                            </li>
                        @endforeach
                    </ul>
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
                        <p class="text-sm font-bold text-ink">{{ $actions[$log->action] ?? $log->action }}</p>
                        @if ($log->from_status || $log->to_status)
                            <p class="text-sm text-ink-soft">{{ $statusLabel($log->from_status) }} &rarr; {{ $statusLabel($log->to_status) }}</p>
                        @endif
                        @if ($log->description)
                            <p class="whitespace-pre-line text-sm text-ink-soft">{{ $log->description }}</p>
                        @endif
                        <p class="text-sm text-muted">{{ $log->user?->name ?? 'Sistem' }} · {{ \App\Support\Wita::format($log->created_at) }}</p>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-side-panel>
    </div>
</x-layouts.app>
