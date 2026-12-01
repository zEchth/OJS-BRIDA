{{-- editorial/partials/production-panel.blade.php
     Isi tab Produksi di halaman detail naskah: galley PDF, pemeriksaan author, metadata artikel, dan kesiapan dijadwalkan.
     Tata letak mengikuti tab Copyediting: kartu kiri berisi bagian beraksen warna, bilah kesiapan dijadwalkan di atasnya.
     Butuh: $productionPanel (App\Support\ProductionPanel::for), $journal, $submission. --}}
@php
    ['files' => $galleys, 'metadata' => $meta, 'canEdit' => $canEditProduction, 'proof' => $proof, 'canSendProof' => $canSendProof, 'crossrefReady' => $crossrefReady, 'readiness' => $readiness, 'defaultKeywords' => $defaultKeywords, 'languages' => $languages, 'licenses' => $licenses] = $productionPanel;
    $psize  = \App\Support\FileSize::format(...);
    $plabel = 'text-xs font-semibold uppercase tracking-wide text-muted';
    $galleysLocked = $proof?->locksGalleys() ?? false;
    $doiLocked = $meta?->isDoiLocked() ?? false;
    $showDoiStatus = filled($journal->doi_prefix) || ($meta?->doi_status ?? 'none') !== 'none';
    $doiStatus = ['none' => 'Belum didaftarkan', 'pending' => filled($meta?->doi_batch_file) ? 'Menunggu hasil Crossref' : 'Menunggu', 'tested' => 'Lolos uji, belum terdaftar', 'registered' => 'Terdaftar', 'failed' => 'Gagal'];
@endphp
<div class="space-y-3">
    <div class="sticky top-below-file-bar z-10 flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5 rounded-xl border border-line-strong bg-white px-3 py-2 text-sm shadow-card transition-shadow duration-200"
         x-data="{ stuck: false, check() { this.stuck = this.$el.getBoundingClientRect().top <= parseFloat(getComputedStyle(this.$el).top) + 1 } }"
         x-init="check()" x-on:scroll.window.passive="check()"
         x-bind:class="stuck && 'shadow-sticky!'">
        @foreach ($readiness['checks'] as $check)
            <span class="inline-flex items-center gap-1.5 {{ $check['ok'] ? 'text-ink' : 'text-ink-soft' }}">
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
                <p class="mt-0.5 text-sm text-muted">Persiapan galley, pemeriksaan author, dan metadata sebelum artikel dijadwalkan.</p>
            </div>
        </header>

        <div class="space-y-2.5 p-4">
            @if ($errors->has('production') || $errors->has('replace_id'))
                <x-alert type="error">{{ $errors->first('production') ?: $errors->first('replace_id') }}</x-alert>
            @endif

            <div class="rounded-lg border border-line-strong p-4">
                <h3 class="text-sm font-bold text-ink">Galley dan pemeriksaan author</h3>
                @if ($galleys->isEmpty())
                    <p class="mt-1.5 px-0 py-0.5 text-sm text-muted">Belum ada galley. Unggah PDF artikel yang akan diterbitkan.</p>
                @else
                    <ul class="mt-1.5 divide-y divide-line overflow-hidden rounded-lg border border-line-strong bg-white">
                        @foreach ($galleys as $galley)
                            <li>
                                <x-file-card :name="$galley->file_name" :url="route('journal.editorial.production.galleys.download', [$journal, $submission, $galley])"
                                             :caption="'Galley · '.$galley->label" :size="$psize($galley->file_size ?? 0)"
                                             :delete-action="$canEditProduction && ! $galleysLocked ? route('journal.editorial.production.galleys.destroy', [$journal, $submission, $galley]) : null"
                                             confirm="Hapus galley ini?" delete-title="Hapus galley" />
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($canEditProduction && $galleysLocked)
                    <p class="mt-2 px-0 py-0.5 text-sm text-muted">{{ $proof->isApproved() ? 'Galley sudah disetujui author dan dikunci.' : 'Galley sedang diperiksa author dan dikunci sampai author menjawab.' }}</p>
                @elseif ($canEditProduction)
                    <form method="POST" action="{{ route('journal.editorial.production.galleys.store', [$journal, $submission]) }}" enctype="multipart/form-data" class="mt-3 space-y-2 border-t border-line pt-3">
                        @csrf
                        <x-input size="compact" name="label" label="Label tombol unduh" placeholder="PDF" :value="old('label')" hint="Teks tombol unduh di halaman artikel. Kosongkan untuk memakai PDF." />
                        <div class="pt-2"><x-file-upload submit :max-size="\App\Models\SubmissionFile::GALLEY_MAX_KB * 1024" name="file" label="Unggah galley PDF" accept=".pdf" /></div>
                        @if ($galleys->isNotEmpty())
                            <div class="pt-2"><x-select size="compact" name="replace_id" label="Ganti galley yang ada (opsional)" :options="$galleys->mapWithKeys(fn ($galley) => [$galley->id => $galley->label.' · '.$galley->file_name])->all()" :value="old('replace_id')" placeholder="Tambah sebagai galley baru" /></div>
                        @endif
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="text-xs text-muted">PDF, maksimal 20 MB, hingga {{ \App\Models\SubmissionFile::GALLEY_MAX_COUNT }} galley.</span>
                        </div>
                    </form>
                @endif

                <div class="mt-3 border-t border-line pt-2.5">
                    <h3 class="text-sm font-bold text-ink">Pemeriksaan author</h3>
                    @if ($proof === null)
                        <div class="mt-1.5 space-y-2">
                            @if ($canSendProof)
                                <form method="POST" action="{{ route('journal.editorial.production.proof.send', [$journal, $submission]) }}" class="space-y-2" data-confirm="Kirim galley ke author? Pengiriman hanya bisa dilakukan sekali dan galley dikunci sampai author menjawab.">
                                    @csrf
                                    <x-textarea size="compact" name="sent_notes" label="Catatan untuk author (opsional)" rows="2" maxlength="5000" :value="old('sent_notes')" />
                                    <div class="flex justify-end border-t border-line pt-3"><x-button type="submit" variant="gold" size="sm">Kirim ke author</x-button></div>
                                </form>
                            @endif
                        </div>
                    @else
                        <dl class="mt-2 grid divide-y divide-line overflow-hidden rounded-lg border border-line-strong text-sm sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                            <div class="px-3 py-2"><dt class="{{ $plabel }}">Dikirim</dt><dd class="text-ink-soft">{{ \App\Support\Wita::format($proof->sent_at) }}</dd></div>
                            <div class="px-3 py-2">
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
                            <div class="px-3 py-2"><dt class="{{ $plabel }}">Dijawab</dt><dd class="text-ink-soft">{{ $proof->responded_at ? \App\Support\Wita::format($proof->responded_at) : '-' }}</dd></div>
                        </dl>
                        @if ($proof->sent_notes)
                            <x-comment-card class="mt-2" :name="$proof->sender?->name ?? 'Editor'" role="Editor" :at="\App\Support\Wita::format($proof->sent_at)">{{ $proof->sent_notes }}</x-comment-card>
                        @endif
                        @if ($proof->response_notes)
                            <x-comment-card class="mt-2" :name="$submission->author->name" role="Author" :at="$proof->responded_at ? \App\Support\Wita::format($proof->responded_at) : null">{{ $proof->response_notes }}</x-comment-card>
                        @endif
                        @if ($proof->needsCorrection())
                            <p class="mt-1.5 px-0 py-0.5 text-sm text-muted">Ganti galley sesuai catatan author lewat form unggah di atas (pakai "Ganti galley yang ada"). Setelah galley diperbarui, artikel dianggap siap.</p>
                        @endif
                    @endif
                </div>
            </div>

            <div class="rounded-lg border border-line-strong p-4">
                <h3 class="text-sm font-bold text-ink">Metadata artikel</h3>
                @if ($canEditProduction)
                    <form method="POST" action="{{ route('journal.editorial.production.metadata.update', [$journal, $submission]) }}" id="metadata-form" class="mt-1.5 space-y-2">
                        @csrf
                        @method('PUT')
                        <x-input size="compact" name="keywords" label="Kata kunci" :value="old('keywords', $meta?->keywords ?? $defaultKeywords)" hint="Pisahkan dengan koma." />
                        <div class="grid gap-2 sm:grid-cols-2">
                            <x-select size="compact" name="language" label="Bahasa artikel" required :options="$languages" :value="old('language', $meta?->language)" placeholder="Pilih bahasa" />
                            @if (filled($submission->license_url))
                                <div>
                                    <p class="{{ $plabel }} mb-1">Lisensi</p>
                                    <p class="text-sm font-semibold text-ink">{{ $licenses[$submission->license_url] ?? $submission->license_url }}</p>
                                    <p class="mt-0.5 text-sm text-muted">Disetujui author saat mengirim naskah dan tidak dapat diganti.</p>
                                </div>
                            @else
                                <x-select size="compact" name="license_url" label="Lisensi" required :options="$licenses" :value="old('license_url', $meta?->license_url)" placeholder="Pilih lisensi" />
                            @endif
                        </div>
                        <x-textarea size="compact" name="references_text" label="Daftar pustaka" rows="3" :value="old('references_text', $meta?->references_text)" hint="Satu rujukan per baris, tanpa judul daftar. Sertakan DOI bila ada." />
                        <div class="grid gap-2 sm:grid-cols-2">
                            <x-input size="compact" name="doi" label="DOI" placeholder="10.12345/jti.2026.0001" :value="old('doi', $meta?->doi)" :disabled="$doiLocked" :hint="$doiLocked ? 'DOI sudah terdaftar di Crossref dan tidak dapat diubah.' : 'Opsional. Kosongkan bila jurnal tidak memakai DOI.'" />
                            @if ($showDoiStatus)
                                <div>
                                    <p class="{{ $plabel }} mb-1">Status DOI</p>
                                    <p class="text-sm text-ink-soft">{{ $doiStatus[$meta?->doi_status ?? 'none'] ?? '-' }}</p>
                                </div>
                            @endif
                        </div>
                    </form>
                    @if (blank($meta?->doi) && filled($journal->doi_prefix))
                        <form method="POST" action="{{ route('journal.editorial.production.doi.generate', [$journal, $submission]) }}" class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2.5">
                            @csrf
                            <span class="text-sm text-muted">Pola {{ $journal->doi_prefix }}/singkatan.tahun.nomor urut. DOI juga dibuat otomatis saat artikel dimasukkan ke edisi.</span>
                            <x-button type="submit" variant="outline" size="sm">Buat DOI otomatis</x-button>
                        </form>
                    @endif
                    <div class="mt-3 flex justify-end border-t border-line pt-2.5">
                        <x-button type="submit" form="metadata-form" variant="gold" size="sm">Simpan metadata</x-button>
                    </div>
                @else
                    <dl class="mt-1.5 grid gap-x-3 gap-y-1.5 text-sm sm:grid-cols-2">
                        <div><dt class="{{ $plabel }}">Kata kunci</dt><dd class="text-ink-soft">{{ $meta?->keywords ?: '-' }}</dd></div>
                        <div><dt class="{{ $plabel }}">Bahasa</dt><dd class="text-ink-soft">{{ $languages[$meta?->language] ?? '-' }}</dd></div>
                        <div><dt class="{{ $plabel }}">Lisensi</dt><dd class="text-ink-soft">{{ $licenses[$meta?->license_url ?? $submission->license_url] ?? '-' }}</dd></div>
                        <div><dt class="{{ $plabel }}">DOI</dt><dd class="text-ink-soft">{{ $meta?->doi ?: '-' }}@if ($showDoiStatus) · {{ $doiStatus[$meta?->doi_status ?? 'none'] ?? '-' }}@endif @if ($meta?->doi_deposited_at) · {{ \App\Support\Wita::format($meta->doi_deposited_at) }}@endif</dd></div>
                        @if ($meta?->doi_last_error && $meta->doi_status === 'failed')
                            <div class="sm:col-span-2"><dt class="{{ $plabel }}">Galat pendaftaran DOI</dt><dd class="text-bad">{{ $meta->doi_last_error }}</dd></div>
                        @endif
                    </dl>
                    @can('registerDoi', $submission)
                        @if ($showDoiStatus && ($meta?->canRequestDoi() ?? true))
                            @if ($crossrefReady)
                                <form method="POST" action="{{ route('journal.editorial.production.doi.register', [$journal, $submission]) }}" class="mt-3 space-y-2 border-t border-line pt-2.5">
                                    @csrf
                                    <x-input size="compact" name="doi" label="DOI" :placeholder="$journal->doi_prefix.'/jti.2026.0001'" :value="old('doi', $meta?->doi)"
                                             :hint="'Harus diawali '.$journal->doi_prefix.'/.'.(blank($meta?->doi) ? ' Kosongkan untuk dibuat otomatis.' : '')" />
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-sm text-muted">{{ $journal->crossref_mode === 'production' ? 'Mengirim DOI ke Crossref lewat antrean.' : 'Mode uji: dikirim ke server uji Crossref dan tidak mendaftarkan DOI sungguhan.' }}</span>
                                        <x-button type="submit" variant="outline" size="sm">{{ $meta?->doi_status === 'failed' ? 'Coba lagi' : 'Daftarkan DOI' }}</x-button>
                                    </div>
                                </form>
                            @else
                                <p class="mt-2 text-sm text-muted">Untuk mendaftarkan DOI, Admin Jurnal perlu melengkapi prefix, username, dan kata sandi di menu Profil Jurnal, tab Crossref &amp; DOI.</p>
                            @endif
                        @endif
                    @endcan
                @endif
                @can('previewCrossrefXml', $submission)
                    @if (filled($meta?->doi) && $submission->issueArticle)
                        <div class="mt-2">
                            <a href="{{ route('journal.editorial.production.crossref-xml', [$journal, $submission]) }}" class="text-sm font-semibold text-gold-dark hover:underline">Lihat XML Crossref</a>
                        </div>
                    @endif
                @endcan
            </div>
        </div>
    </section>
</div>
