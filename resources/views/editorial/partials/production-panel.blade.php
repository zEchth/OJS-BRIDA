{{-- editorial/partials/production-panel.blade.php
     Isi tab Produksi di halaman detail naskah: galley PDF, pemeriksaan author, metadata artikel, dan kesiapan dijadwalkan.
     Tata letak mengikuti tab Copyediting: kartu kiri berisi bagian beraksen warna, bilah kesiapan dijadwalkan di atasnya.
     Butuh: $productionPanel (App\Support\ProductionPanel::for), $journal, $submission. --}}
@php
    ['files' => $galleys, 'metadata' => $meta, 'canEdit' => $canEditProduction, 'proof' => $proof, 'canSendProof' => $canSendProof, 'readiness' => $readiness, 'defaultKeywords' => $defaultKeywords, 'languages' => $languages, 'licenses' => $licenses] = $productionPanel;
    $psize  = fn ($bytes) => $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.').' MB' : number_format(max($bytes, 1024) / 1024, 0, ',', '.').' KB';
    $plabel = 'text-[0.6875rem] font-semibold uppercase tracking-wide text-muted';
    $galleysLocked = $proof?->locksGalleys() ?? false;
    $doiLocked = $meta?->isDoiLocked() ?? false;
    $doiStatus = ['none' => 'Belum didaftarkan', 'pending' => 'Menunggu', 'registered' => 'Terdaftar', 'failed' => 'Gagal'];
@endphp
<div class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5 rounded-xl border border-line-strong bg-white px-3 py-2 text-xs shadow-card">
        @foreach ($readiness['checks'] as $check)
            <span class="inline-flex items-center gap-1.5 {{ $check['ok'] ? 'text-ink' : 'text-ink/70' }}">
                <x-icon :name="$check['ok'] ? 'check-circle' : 'alert-triangle'" class="h-3.5 w-3.5 shrink-0 {{ $check['ok'] ? 'text-ok' : 'text-warn' }}" />
                {{ $check['label'] }}
            </span>
        @endforeach
        @if ($readiness['ready'])
            <x-badge tone="ok">Siap dijadwalkan</x-badge>
        @else
            <x-badge tone="warn">Belum siap dijadwalkan</x-badge>
        @endif
    </div>

    <section class="overflow-hidden rounded-xl border border-line-strong bg-white shadow-card">
        <header class="flex items-start gap-3 px-4 pt-4">
            <span class="mt-0.5 h-8 w-1 shrink-0 rounded-full bg-gold" aria-hidden="true"></span>
            <div class="min-w-0">
                <h2 class="text-lg font-bold tracking-tight text-ink">Produksi</h2>
                <p class="mt-0.5 text-xs text-muted">Persiapan galley, pemeriksaan author, dan metadata sebelum artikel dijadwalkan.</p>
            </div>
        </header>

        <div class="space-y-2.5 p-4">
            @if ($errors->has('production') || $errors->has('replace_id'))
                <x-alert type="error">{{ $errors->first('production') ?: $errors->first('replace_id') }}</x-alert>
            @endif

            <div class="rounded-lg border border-l-4 border-line-strong border-l-gold bg-white p-2.5">
                <h3 class="text-xs font-bold text-ink">Galley dan pemeriksaan author</h3>
                @if ($galleys->isEmpty())
                    <p class="mt-1.5 px-0 py-0.5 text-xs text-muted">Belum ada galley. Unggah PDF artikel yang akan diterbitkan.</p>
                @else
                    <ul class="mt-1.5 space-y-1.5">
                        @foreach ($galleys as $galley)
                            <li class="flex items-center gap-2.5 rounded-md px-2.5 py-1.5 ring-1 ring-line">
                                <span class="min-w-0 flex-1">
                                    <a href="{{ route('journal.editorial.production.galleys.download', [$journal, $submission, $galley]) }}" class="block truncate text-xs font-semibold text-ink underline decoration-gold underline-offset-2">{{ $galley->file_name }}</a>
                                    <span class="block text-xs text-muted">{{ $galley->label }}</span>
                                </span>
                                <span class="shrink-0 text-xs text-muted">{{ $psize($galley->file_size ?? 0) }}</span>
                                @if ($canEditProduction && ! $galleysLocked)
                                    <form method="POST" action="{{ route('journal.editorial.production.galleys.destroy', [$journal, $submission, $galley]) }}" data-confirm="Hapus galley ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="shrink-0 text-xs font-semibold text-bad hover:underline">Hapus</button>
                                    </form>
                                @endif
                                <a href="{{ route('journal.editorial.production.galleys.download', [$journal, $submission, $galley]) }}" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-line-strong text-ink transition hover:bg-sand" title="Unduh {{ $galley->file_name }}" aria-label="Unduh {{ $galley->file_name }}"><x-icon name="download" class="h-4 w-4" /></a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($canEditProduction && $galleysLocked)
                    <p class="mt-2 px-0 py-0.5 text-xs text-muted">{{ $proof->isApproved() ? 'Galley sudah disetujui author dan dikunci.' : 'Galley sedang diperiksa author dan dikunci sampai author menjawab.' }}</p>
                @elseif ($canEditProduction)
                    <form method="POST" action="{{ route('journal.editorial.production.galleys.store', [$journal, $submission]) }}" enctype="multipart/form-data" class="mt-2 space-y-2 px-0 py-1">
                        @csrf
                        <div class="flex flex-wrap items-end gap-2">
                            <div class="w-full sm:w-28"><x-input size="sm" name="label" label="Label" placeholder="PDF" :value="old('label')" /></div>
                            <div class="min-w-0 flex-1 basis-56"><x-file-upload name="file" label="Unggah galley PDF" accept=".pdf" size="sm" /></div>
                            <x-button type="submit" variant="outline" size="xs" class="py-1.5!">Unggah</x-button>
                        </div>
                        @if ($galleys->isNotEmpty())
                            <x-select size="sm" name="replace_id" label="Ganti galley yang ada (opsional)" :options="$galleys->mapWithKeys(fn ($galley) => [$galley->id => $galley->label.' · '.$galley->file_name])->all()" :value="old('replace_id')" placeholder="Tambah sebagai galley baru" />
                        @endif
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="text-xs text-muted">PDF, maksimal 20 MB, hingga {{ \App\Models\SubmissionFile::GALLEY_MAX_COUNT }} galley.</span>
                        </div>
                    </form>
                @endif

                <div class="mt-3 border-t border-line pt-2.5">
                    <h3 class="text-xs font-bold text-ink">Pemeriksaan author</h3>
                    <p class="text-xs text-muted">Author memeriksa galley final sekali sebelum artikel dijadwalkan.</p>
                    @if ($proof === null)
                        <div class="mt-1.5 space-y-2">
                            <p class="px-0 py-0.5 text-xs text-muted">Galley belum dikirim ke author. Artikel baru siap dijadwalkan setelah author menjawab.</p>
                            @if ($canSendProof)
                                <form method="POST" action="{{ route('journal.editorial.production.proof.send', [$journal, $submission]) }}" class="space-y-2" data-confirm="Kirim galley ke author? Pengiriman hanya bisa dilakukan sekali dan galley dikunci sampai author menjawab.">
                                    @csrf
                                    <x-textarea size="sm" name="sent_notes" label="Catatan untuk author (opsional)" rows="2" maxlength="5000" :value="old('sent_notes')" />
                                    <div class="flex justify-end"><x-button type="submit" variant="gold" size="sm">Kirim ke author</x-button></div>
                                </form>
                            @endif
                        </div>
                    @else
                        <dl class="mt-1.5 grid gap-x-3 gap-y-1.5 px-0 py-1 text-xs sm:grid-cols-3">
                            <div><dt class="{{ $plabel }}">Dikirim</dt><dd class="text-ink/80">{{ \App\Support\Wita::format($proof->sent_at) }}</dd></div>
                            <div>
                                <dt class="{{ $plabel }}">Jawaban author</dt>
                                <dd>
                                    @if ($proof->response === null)
                                        <x-badge tone="warn">Menunggu author</x-badge>
                                    @elseif ($proof->isApproved())
                                        <x-badge tone="ok">Disetujui</x-badge>
                                    @else
                                        <x-badge :tone="$proof->revised_at ? 'ok' : 'bad'">{{ $proof->revised_at ? 'Perbaikan dikerjakan' : 'Perbaikan diminta' }}</x-badge>
                                    @endif
                                </dd>
                            </div>
                            <div><dt class="{{ $plabel }}">Dijawab</dt><dd class="text-ink/80">{{ $proof->responded_at ? \App\Support\Wita::format($proof->responded_at) : '-' }}</dd></div>
                        </dl>
                        @if ($proof->sent_notes)
                            <div class="mt-1.5 px-0 py-0.5 text-xs"><p class="{{ $plabel }}">Catatan Anda</p><p class="whitespace-pre-line text-ink/80">{{ $proof->sent_notes }}</p></div>
                        @endif
                        @if ($proof->response_notes)
                            <div class="mt-1.5 px-0 py-0.5 text-xs"><p class="{{ $plabel }}">Catatan author</p><p class="whitespace-pre-line text-ink/80">{{ $proof->response_notes }}</p></div>
                        @endif
                        @if ($proof->needsCorrection())
                            <p class="mt-1.5 px-0 py-0.5 text-xs text-muted">Ganti galley sesuai catatan author lewat form unggah di atas (pakai "Ganti galley yang ada"). Setelah galley diperbarui, artikel dianggap siap.</p>
                        @endif
                    @endif
                </div>
            </div>

            <div class="rounded-lg border border-l-4 border-line-strong border-l-ok bg-white p-2.5">
                <h3 class="text-xs font-bold text-ink">Metadata artikel</h3>
                @if ($canEditProduction)
                    <form method="POST" action="{{ route('journal.editorial.production.metadata.update', [$journal, $submission]) }}" id="metadata-form" class="mt-1.5 space-y-2">
                        @csrf
                        @method('PUT')
                        <x-input size="sm" name="keywords" label="Kata kunci" :value="old('keywords', $meta?->keywords ?? $defaultKeywords)" hint="Pisahkan dengan koma." />
                        <div class="grid gap-2 sm:grid-cols-2">
                            <x-select size="sm" name="language" label="Bahasa artikel" required :options="$languages" :value="old('language', $meta?->language)" placeholder="Pilih bahasa" />
                            <x-select size="sm" name="license_url" label="Lisensi" required :options="$licenses" :value="old('license_url', $meta?->license_url)" placeholder="Pilih lisensi" />
                        </div>
                        <x-textarea size="sm" name="references_text" label="Daftar pustaka" rows="3" :value="old('references_text', $meta?->references_text)" />
                        <div class="grid gap-2 sm:grid-cols-2">
                            <x-input size="sm" name="doi" label="DOI" placeholder="10.12345/jti.2026.0001" :value="old('doi', $meta?->doi)" :disabled="$doiLocked" :hint="$doiLocked ? 'DOI sudah terdaftar di Crossref dan tidak dapat diubah.' : 'Opsional. Kosongkan bila jurnal tidak memakai DOI.'" />
                            <div>
                                <p class="{{ $plabel }} mb-1">Status DOI</p>
                                <p class="text-xs text-ink/80">{{ $doiStatus[$meta?->doi_status ?? 'none'] ?? '-' }}</p>
                            </div>
                        </div>
                    </form>
                    @if (blank($meta?->doi) && filled($journal->doi_prefix))
                        <form method="POST" action="{{ route('journal.editorial.production.doi.generate', [$journal, $submission]) }}" class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2.5">
                            @csrf
                            <span class="text-xs text-muted">Pola {{ $journal->doi_prefix }}/singkatan.tahun.nomor urut. DOI juga dibuat otomatis saat artikel dimasukkan ke edisi.</span>
                            <x-button type="submit" variant="outline" size="xs">Buat DOI otomatis</x-button>
                        </form>
                    @endif
                    <div class="mt-3 flex justify-end border-t border-line pt-2.5">
                        <x-button type="submit" form="metadata-form" variant="gold" size="sm">Simpan metadata</x-button>
                    </div>
                @else
                    <dl class="mt-1.5 grid gap-x-3 gap-y-1.5 rounded-md bg-sand px-2.5 py-2 text-xs sm:grid-cols-2">
                        <div><dt class="{{ $plabel }}">Kata kunci</dt><dd class="text-ink/80">{{ $meta?->keywords ?: '-' }}</dd></div>
                        <div><dt class="{{ $plabel }}">Bahasa</dt><dd class="text-ink/80">{{ $languages[$meta?->language] ?? '-' }}</dd></div>
                        <div><dt class="{{ $plabel }}">Lisensi</dt><dd class="text-ink/80">{{ $licenses[$meta?->license_url] ?? '-' }}</dd></div>
                        <div><dt class="{{ $plabel }}">DOI</dt><dd class="text-ink/80">{{ $meta?->doi ?: '-' }} · {{ $doiStatus[$meta?->doi_status ?? 'none'] ?? '-' }}@if ($meta?->doi_deposited_at) · {{ \App\Support\Wita::format($meta->doi_deposited_at) }}@endif</dd></div>
                        @if ($meta?->doi_last_error && $meta->doi_status === 'failed')
                            <div class="sm:col-span-2"><dt class="{{ $plabel }}">Galat pendaftaran DOI</dt><dd class="text-bad">{{ $meta->doi_last_error }}</dd></div>
                        @endif
                    </dl>
                    @can('retryDoi', $submission)
                        @if ($meta?->doi_status === 'failed')
                            <form method="POST" action="{{ route('journal.editorial.production.doi.retry', [$journal, $submission]) }}" class="mt-2 flex flex-wrap items-center justify-between gap-2">
                                @csrf
                                <span class="text-xs text-muted">Mengirim ulang deposit DOI ke Crossref lewat antrean.</span>
                                <x-button type="submit" variant="outline" size="sm">Coba lagi</x-button>
                            </form>
                        @endif
                    @endcan
                @endif
                @can('previewCrossrefXml', $submission)
                    @if (filled($meta?->doi) && $submission->issueArticle)
                        <div class="mt-2">
                            <a href="{{ route('journal.editorial.production.crossref-xml', [$journal, $submission]) }}" class="text-xs font-semibold text-gold-dark hover:underline">Lihat XML Crossref</a>
                        </div>
                    @endif
                @endcan
            </div>
        </div>
    </section>
</div>
