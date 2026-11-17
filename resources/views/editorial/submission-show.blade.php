{{-- editorial/submission-show.blade.php -- Detail naskah untuk EIC (hanya baca; aksi keputusan di tiket berikutnya). --}}
@php
    $row   = 'grid gap-0.5 px-4 py-2 text-xs sm:grid-cols-4';
    $size  = fn ($bytes) => $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.').' MB' : number_format(max($bytes, 1024) / 1024, 0, ',', '.').' KB';
    $statusLabel = fn (?string $value) => \App\Enums\SubmissionStatus::tryFrom((string) $value)?->label() ?? $value;
    $snapshot = collect($submission->requirements_snapshot ?? []);
@endphp

<x-layouts.app :title="$submission->display_id" :heading="$heading ?? 'Screening'">
    <x-slot:actions>
        <x-button size="sm" :href="$backUrl ?? route('journal.editorial.screening', $journal)">&larr; {{ $backLabel ?? 'Screening' }}</x-button>
    </x-slot:actions>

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
        <span class="ml-auto flex items-center gap-2 text-xs">
            @if ($submission->due_at && $extendTarget)
                @include('editorial.partials.extend-deadline', [
                    'target'  => $extendTarget,
                    'current' => $extendTarget === 'revision' ? ($submission->revisions->firstWhere('status', 'awaiting_author')?->due_date ?? $submission->due_at) : $submission->due_at,
                    'label'   => ['revision' => 'revisi', 'production' => 'production', 'copyediting' => 'copyediting'][$extendTarget],
                    'review'  => null,
                ])
            @endif
            <span class="font-semibold text-ink/70">Tenggat tahap</span>
            <x-due-badge :at="$submission->due_at" />
        </span>
        <h2 class="order-last w-full text-xl font-bold tracking-tight text-ink">{{ $submission->display_title }}</h2>
    </div>

    <x-panel class="mb-6">
        @php $revisionFiles = isset($revisions) ? $revisions->flatMap(fn ($rev) => $rev->files->map(fn ($f) => [$rev, $f])) : collect(); @endphp
        @php
            $copyeditFiles = ($copyeditingPanel ?? null)['files'] ?? collect();
            $galleyFiles   = ($productionPanel ?? null)['files'] ?? collect();
            $fileTotal     = $files->count() + $revisionFiles->count() + $copyeditFiles->count() + $galleyFiles->count();
        @endphp
        <div class="p-4" x-data="{ open: false }">
            @if ($fileTotal === 0)
                <p class="text-xs text-muted">Belum ada berkas.</p>
            @else
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs text-muted">{{ $fileTotal }} berkas</p>
                    <button type="button" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gold-dark hover:underline" x-on:click="open = ! open" x-bind:aria-expanded="open">
                        <span x-show="! open">Lihat berkas</span>
                        <span x-show="open" x-cloak>Sembunyikan berkas</span>
                        <x-icon name="chevron-down" class="h-3.5 w-3.5 transition" x-bind:class="open && 'rotate-180'" />
                    </button>
                </div>
                <ul x-show="open" x-cloak class="mt-2 space-y-1.5">
                    @foreach ($files as $file)
                        <li class="flex items-center gap-2.5 rounded-lg border border-l-4 border-line-strong bg-white px-2.5 py-1.5 {{ $file->file_type === $manuscript ? 'border-l-gold' : 'border-l-info' }}">
                            <span class="min-w-0 flex-1">
                                <a href="{{ route($downloadRoute ?? 'journal.editorial.submissions.files.download', [$journal, $submission, $file]) }}" class="block truncate text-[0.6875rem] font-semibold text-ink underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                                <span class="block text-[0.6875rem] text-muted">{{ $file->file_type === $manuscript ? 'Naskah utama' : 'Berkas pendukung' }}</span>
                            </span>
                            @unless ($file->visible_to_reviewer)
                                <x-badge tone="neutral">Tidak terlihat reviewer</x-badge>
                            @endunless
                            <span class="shrink-0 text-xs text-muted">{{ $size($file->file_size ?? 0) }}</span>
                            <a href="{{ route($downloadRoute ?? 'journal.editorial.submissions.files.download', [$journal, $submission, $file]) }}" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-line-strong text-ink transition hover:bg-sand" title="Unduh {{ $file->file_name }}" aria-label="Unduh {{ $file->file_name }}"><x-icon name="download" class="h-4 w-4" /></a>
                        </li>
                    @endforeach
                    @foreach ($revisionFiles as [$rev, $file])
                        <li class="flex items-center gap-2.5 rounded-lg border border-l-4 border-line-strong border-l-ok bg-ok-soft/30 px-2.5 py-1.5">
                            <span class="min-w-0 flex-1">
                                <a href="{{ route($downloadRoute ?? 'journal.editorial.submissions.files.download', [$journal, $submission, $file]) }}" class="block truncate text-[0.6875rem] font-semibold text-ink underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                                <span class="block text-[0.6875rem] text-muted">{{ $file->revisionLabel() }} ke-{{ $rev->revision_number }}</span>
                            </span>
                            <span class="shrink-0 text-xs text-muted">{{ $size($file->file_size ?? 0) }}</span>
                            <a href="{{ route($downloadRoute ?? 'journal.editorial.submissions.files.download', [$journal, $submission, $file]) }}" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-line-strong text-ink transition hover:bg-sand" title="Unduh {{ $file->file_name }}" aria-label="Unduh {{ $file->file_name }}"><x-icon name="download" class="h-4 w-4" /></a>
                        </li>
                    @endforeach
                    @foreach ($copyeditFiles as $file)
                        <li class="flex items-center gap-2.5 rounded-lg border border-l-4 border-line-strong border-l-warn bg-white px-2.5 py-1.5">
                            <span class="min-w-0 flex-1">
                                <a href="{{ route('journal.editorial.copyediting.files.download', [$journal, $submission, $file]) }}" class="block truncate text-[0.6875rem] font-semibold text-ink underline decoration-gold underline-offset-2">{{ $file->file_name }}</a>
                                <span class="block text-[0.6875rem] text-muted">{{ $file->version_number === \App\Models\SubmissionFile::COPYEDIT_CORRECTION_VERSION ? 'Copyediting · Perbaikan' : 'Copyediting · Hasil sunting' }}</span>
                            </span>
                            <span class="shrink-0 text-xs text-muted">{{ $size($file->file_size ?? 0) }}</span>
                            <a href="{{ route('journal.editorial.copyediting.files.download', [$journal, $submission, $file]) }}" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-line-strong text-ink transition hover:bg-sand" title="Unduh {{ $file->file_name }}" aria-label="Unduh {{ $file->file_name }}"><x-icon name="download" class="h-4 w-4" /></a>
                        </li>
                    @endforeach
                    @foreach ($galleyFiles as $galley)
                        <li class="flex items-center gap-2.5 rounded-lg border border-l-4 border-line-strong border-l-gold-dark bg-white px-2.5 py-1.5">
                            <span class="min-w-0 flex-1">
                                <a href="{{ route('journal.editorial.production.galleys.download', [$journal, $submission, $galley]) }}" class="block truncate text-[0.6875rem] font-semibold text-ink underline decoration-gold underline-offset-2">{{ $galley->file_name }}</a>
                                <span class="block text-[0.6875rem] text-muted">Galley · {{ $galley->label }}</span>
                            </span>
                            <span class="shrink-0 text-xs text-muted">{{ $size($galley->file_size ?? 0) }}</span>
                            <a href="{{ route('journal.editorial.production.galleys.download', [$journal, $submission, $galley]) }}" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-line-strong text-ink transition hover:bg-sand" title="Unduh {{ $galley->file_name }}" aria-label="Unduh {{ $galley->file_name }}"><x-icon name="download" class="h-4 w-4" /></a>
                        </li>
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

    @if ($conflict)
        <x-alert type="warning" class="mb-6">Anda adalah penulis naskah ini sehingga tidak dapat memutuskannya. EIC lain harus memprosesnya.</x-alert>
    @elseif ($canScreen)
        <div class="mb-6"
             x-data="{ forwardOpen: {{ $errors->hasAny(['section_editor_id', 'internal_notes']) ? 'true' : 'false' }}, rejectOpen: {{ $errors->hasAny(['comments_to_author', 'reject_notes']) ? 'true' : 'false' }} }"
             x-on:keydown.escape.window="forwardOpen = false; rejectOpen = false">
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gold/50 bg-white px-5 py-4 shadow-card">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="h-6 w-1 shrink-0 rounded-full bg-gold" aria-hidden="true"></span>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold tracking-tight text-ink">Keputusan screening</h2>
                        <p class="mt-0.5 text-xs text-muted">Teruskan naskah ke review dengan memilih Section Editor, atau tolak (desk reject).</p>
                    </div>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <x-button type="button" variant="gold" x-on:click="forwardOpen = true">Teruskan ke review</x-button>
                    <x-button type="button" variant="danger" x-on:click="rejectOpen = true">Tolak naskah</x-button>
                </div>
            </div>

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
                                <x-select size="compact" name="section_editor_id" label="Section Editor" required :options="$candidates->pluck('name', 'id')->all()" :value="old('section_editor_id')" placeholder="Pilih Section Editor" />
                                <x-textarea size="compact" name="internal_notes" label="Catatan internal (opsional, tidak terlihat author)" rows="3" maxlength="2000" :value="old('internal_notes')" />
                            </div>
                            <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
                                <x-button type="button" variant="outline" x-on:click="forwardOpen = false">Batal</x-button>
                                <x-button type="submit" variant="gold">Teruskan ke review</x-button>
                            </footer>
                        </form>
                    @endif
                </div>
            </div>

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

    @if ($canTerminate ?? false)
        <div class="mb-2"
             x-data="{ terminateOpen: {{ $errors->hasAny(['termination', 'termination_reason']) ? 'true' : 'false' }} }"
             x-on:keydown.escape.window="terminateOpen = false">
            <div class="flex justify-end">
                <x-button type="button" variant="danger" size="sm" x-on:click="terminateOpen = true">Hentikan naskah</x-button>
            </div>

            <x-form-modal model="terminateOpen" title="Hentikan naskah" :action="route('journal.editorial.submissions.terminate', [$journal, $submission])"
                          submit="Hentikan naskah" variant="danger"
                          confirm="Hentikan naskah ini? Naskah dikeluarkan dari edisi dan tugas copyediting dibatalkan. Tindakan ini tidak dapat dibatalkan.">
                <div class="space-y-3 text-xs text-ink/80">
                    <div>
                        <p class="font-semibold text-ink">Kapan penghentian diperlukan</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-4">
                            <li>Ditemukan plagiarisme, duplikasi publikasi, atau data yang dipalsukan.</li>
                            <li>Ada sengketa kepenulisan atau hak cipta yang belum terselesaikan.</li>
                            <li>Naskah melanggar etika publikasi dan tidak dapat diperbaiki lewat revisi.</li>
                        </ul>
                    </div>
                    <div>
                        <p class="font-semibold text-ink">Yang terjadi setelah dihentikan</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-4">
                            <li>Naskah ditarik dari proses terbit dan dikeluarkan dari edisi.</li>
                            <li>Tugas copyediting yang berjalan dibatalkan.</li>
                            <li>Author diberi tahu beserta alasan yang Anda tulis di bawah.</li>
                            <li>Tindakan ini tidak dapat dibatalkan.</li>
                        </ul>
                    </div>
                    <p class="rounded-md bg-sand/70 px-2.5 py-1.5">Untuk naskah yang hanya perlu diperbaiki, gunakan keputusan revisi, bukan penghentian.</p>
                </div>
                <x-textarea size="compact" name="termination_reason" label="Alasan penghentian" required rows="4" maxlength="2000" :value="old('termination_reason')" hint="Alasan ini dicatat di riwayat dan dikirim ke author." />
            </x-form-modal>
        </div>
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

    <div class="grid items-start gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-panel icon="file-text" title="Metadata">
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

            <x-panel icon="users" title="Penulis">
                @if ($submission->contributors->isEmpty())
                    <p class="px-4 py-3 text-xs text-muted">Belum ada penulis tercatat.</p>
                @else
                    <ol class="divide-y divide-line">
                        @foreach ($submission->contributors as $contributor)
                            <li class="px-4 py-2 text-xs">
                                <span class="font-semibold text-ink">{{ $loop->iteration }}. {{ $contributor->author_name }}</span>
                                @if ($contributor->is_corresponding) <x-badge tone="gold">Korespondensi</x-badge> @endif
                                @if ($contributor->user_id === $submission->author_id) <x-badge tone="neutral">Pengirim</x-badge> @endif
                                <span class="block text-[0.6875rem] text-muted">{{ collect([$contributor->email, $contributor->affiliation, $countries[$contributor->country] ?? null, $contributor->orcid])->filter()->implode(' · ') }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-panel>

            <x-panel icon="clipboard-check" title="Persyaratan yang disetujui author" :subtitle="$submission->requirements_agreed_at ? 'Disetujui '.\App\Support\Wita::format($submission->requirements_agreed_at) : null">
                @if ($snapshot->isEmpty())
                    <p class="px-4 py-3 text-xs text-muted">Tidak ada butir persyaratan yang dicentang.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($snapshot as $item)
                            <li class="flex items-start gap-2 px-4 py-2 text-xs">
                                <x-icon name="check-circle" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-ok" />
                                <span>{{ $item['content'] ?? '' }} @if (! empty($item['is_required'])) <span class="text-[0.6875rem] text-muted">(wajib)</span> @endif</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>

        <div class="space-y-6">
            <x-panel icon="info" title="Ringkasan">
                <dl class="divide-y divide-line text-xs">
                    <div class="px-4 py-2"><dt class="text-[0.6875rem] font-semibold text-ink/70">Author (pengirim)</dt><dd>{{ $submission->author->name }}<span class="block text-[0.6875rem] text-muted">{{ $submission->author->email }}</span></dd></div>
                    <div class="px-4 py-2"><dt class="text-[0.6875rem] font-semibold text-ink/70">Seksi</dt><dd>{{ $submission->section->name }}</dd></div>
                    @if ($submission->sectionEditor)
                        <div class="px-4 py-2" x-data="{ reassignOpen: {{ $errors->has('section_editor_id') ? 'true' : 'false' }} }" x-on:keydown.escape.window="reassignOpen = false">
                            <dt class="text-[0.6875rem] font-semibold text-ink/70">Section Editor</dt>
                            <dd class="flex flex-wrap items-center justify-between gap-2">
                                <span>{{ $submission->sectionEditor->name }}</span>
                                @if (($sectionEditorCandidates ?? collect())->isNotEmpty())
                                    <x-button type="button" variant="outline" size="sm" x-on:click="reassignOpen = true">Ganti</x-button>
                                    <x-form-modal model="reassignOpen" title="Ganti Section Editor"
                                                  :action="route('journal.editorial.submissions.section-editor', [$journal, $submission])" submit="Ganti Section Editor"
                                                  confirm="Ganti Section Editor naskah ini? Section Editor sekarang kehilangan akses.">
                                        <p class="text-left text-xs text-muted">Saat ini: {{ $submission->sectionEditor->name }}. Review yang berjalan ditangani Section Editor baru.</p>
                                        <x-select size="compact" name="section_editor_id" label="Section Editor pengganti" required :options="$sectionEditorCandidates->pluck('name', 'id')->all()" placeholder="Pilih Section Editor" />
                                    </x-form-modal>
                                @endif
                            </dd>
                        </div>
                    @endif
                    <div class="px-4 py-2"><dt class="text-[0.6875rem] font-semibold text-ink/70">Jenis naskah</dt><dd>{{ $submission->manuscriptType->name }}</dd></div>
                    <div class="px-4 py-2"><dt class="text-[0.6875rem] font-semibold text-ink/70">Dikirim</dt><dd>{{ \App\Support\Wita::format($submission->submitted_at) ?? '-' }}</dd></div>
                </dl>
            </x-panel>

            <x-panel icon="history" title="Riwayat">
                <div class="p-4">
                    @if ($history->isEmpty())
                        <p class="text-xs text-muted">Belum ada riwayat.</p>
                    @else
                        <ol class="max-h-96 overflow-y-auto overscroll-contain">
                            @foreach ($history as $log)
                                <li class="relative pb-4 pl-6 last:pb-0">
                                    @unless ($loop->last)
                                        <span class="absolute bottom-0 left-[0.3125rem] top-3 w-px bg-line-strong" aria-hidden="true"></span>
                                    @endunless
                                    <span class="absolute left-0 top-1.5 h-[0.6875rem] w-[0.6875rem] rounded-full {{ ($log->from_status || $log->to_status) ? 'bg-gold' : 'bg-info' }}" aria-hidden="true"></span>
                                    <p class="text-xs font-bold text-ink">{{ $actions[$log->action] ?? $log->action }}</p>
                                    @if ($log->from_status || $log->to_status)
                                        <p class="text-xs text-ink/70">{{ $statusLabel($log->from_status) }} &rarr; {{ $statusLabel($log->to_status) }}</p>
                                    @endif
                                    @if ($log->description)
                                        <p class="whitespace-pre-line text-xs text-ink/80">{{ $log->description }}</p>
                                    @endif
                                    <p class="text-xs text-muted">{{ $log->user?->name ?? 'Sistem' }} · {{ \App\Support\Wita::format($log->created_at) }}</p>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </x-panel>
        </div>
    </div>
</x-layouts.app>
