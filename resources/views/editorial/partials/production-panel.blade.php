{{-- editorial/partials/production-panel.blade.php
     Isi tab Produksi di halaman detail naskah: galley PDF, metadata artikel, dan kesiapan dijadwalkan.
     Butuh: $productionPanel (App\Support\ProductionPanel::for), $journal, $submission. --}}
@php
    ['files' => $galleys, 'metadata' => $meta, 'canEdit' => $canEditProduction, 'proof' => $proof, 'canSendProof' => $canSendProof, 'readiness' => $readiness, 'defaultKeywords' => $defaultKeywords, 'languages' => $languages, 'licenses' => $licenses] = $productionPanel;
    $psize  = fn ($bytes) => $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.').' MB' : number_format(max($bytes, 1024) / 1024, 0, ',', '.').' KB';
    $plabel = 'text-[10px] font-semibold uppercase tracking-wide text-muted';
    $galleysLocked = $proof?->locksGalleys() ?? false;
    $doiLocked = $meta?->isDoiLocked() ?? false;
    $doiStatus = ['none' => 'Belum didaftarkan', 'pending' => 'Menunggu', 'registered' => 'Terdaftar', 'failed' => 'Gagal'];
@endphp
<div class="grid items-start gap-3 xl:grid-cols-3">
    <div class="space-y-3 xl:col-span-2">
        @if ($errors->has('production') || $errors->has('replace_id'))
            <x-alert type="error">{{ $errors->first('production') ?: $errors->first('replace_id') }}</x-alert>
        @endif

        <x-panel title="Galley" icon="file-text">
            @if ($galleys->isEmpty())
                <p class="px-3 py-2.5 text-xs text-muted">Belum ada galley. Unggah PDF artikel yang akan diterbitkan.</p>
            @else
                <ul class="divide-y divide-line border-b border-line">
                    @foreach ($galleys as $galley)
                        <li class="flex items-center justify-between gap-3 px-3 py-1.5 text-xs">
                            <span class="min-w-0">
                                <a href="{{ route('journal.editorial.production.galleys.download', [$journal, $submission, $galley]) }}" class="block truncate font-semibold text-ink underline decoration-gold underline-offset-2">{{ $galley->file_name }}</a>
                                <span class="text-[11px] text-muted">{{ $galley->label }} · {{ $psize($galley->file_size ?? 0) }}</span>
                            </span>
                            @if ($canEditProduction && ! $galleysLocked)
                                <form method="POST" action="{{ route('journal.editorial.production.galleys.destroy', [$journal, $submission, $galley]) }}" data-confirm="Hapus galley ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="shrink-0 font-semibold text-bad hover:underline">Hapus</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($canEditProduction && $galleysLocked)
                <p class="bg-sand/40 px-3 py-2 text-[11px] text-muted">{{ $proof->isApproved() ? 'Galley sudah disetujui author dan dikunci.' : 'Galley sedang diperiksa author dan dikunci sampai author menjawab.' }}</p>
            @elseif ($canEditProduction)
                <form method="POST" action="{{ route('journal.editorial.production.galleys.store', [$journal, $submission]) }}" enctype="multipart/form-data" class="space-y-2 bg-sand/40 px-3 py-2.5">
                    @csrf
                    <div class="grid gap-2 sm:grid-cols-3">
                        <div class="sm:col-span-2"><x-file-field name="file" label="Unggah galley PDF" accept=".pdf" /></div>
                        <x-input size="sm" name="label" label="Label" placeholder="PDF" :value="old('label')" />
                    </div>
                    @if ($galleys->isNotEmpty())
                        <x-select size="sm" name="replace_id" label="Ganti galley yang ada (opsional)" :options="$galleys->mapWithKeys(fn ($galley) => [$galley->id => $galley->label.' · '.$galley->file_name])->all()" :value="old('replace_id')" placeholder="Tambah sebagai galley baru" />
                    @endif
                    <div class="flex flex-wrap items-center gap-3">
                        <x-button type="submit" variant="outline" size="sm">Unggah</x-button>
                        <span class="text-[11px] text-muted">PDF, maksimal 20 MB, hingga {{ \App\Models\SubmissionFile::GALLEY_MAX_COUNT }} galley.</span>
                    </div>
                </form>
            @endif
        </x-panel>

        <x-panel title="Pemeriksaan author" icon="users" subtitle="Author memeriksa galley final sekali sebelum artikel dijadwalkan.">
            @if ($proof === null)
                <div class="space-y-2 px-3 py-2.5 text-xs">
                    <p class="text-muted">Galley belum dikirim ke author. Artikel baru siap dijadwalkan setelah author menjawab.</p>
                    @if ($canSendProof)
                        <form method="POST" action="{{ route('journal.editorial.production.proof.send', [$journal, $submission]) }}" class="space-y-2" data-confirm="Kirim galley ke author? Pengiriman hanya bisa dilakukan sekali dan galley dikunci sampai author menjawab.">
                            @csrf
                            <x-textarea size="sm" name="sent_notes" label="Catatan untuk author (opsional)" rows="2" maxlength="5000" :value="old('sent_notes')" />
                            <x-button type="submit" variant="gold" size="sm">Kirim ke author</x-button>
                        </form>
                    @endif
                </div>
            @else
                <dl class="grid gap-x-3 gap-y-1.5 px-3 py-2.5 text-xs sm:grid-cols-3">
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
                    <div class="mx-3 mb-2 rounded-md bg-sand/70 px-2.5 py-1.5 text-xs"><p class="{{ $plabel }}">Catatan Anda</p><p class="whitespace-pre-line text-ink/80">{{ $proof->sent_notes }}</p></div>
                @endif
                @if ($proof->response_notes)
                    <div class="mx-3 mb-2 rounded-md bg-sand/70 px-2.5 py-1.5 text-xs"><p class="{{ $plabel }}">Catatan author</p><p class="whitespace-pre-line text-ink/80">{{ $proof->response_notes }}</p></div>
                @endif
                @if ($proof->needsCorrection())
                    <p class="border-t border-line bg-sand/40 px-3 py-2 text-[11px] text-muted">Ganti galley sesuai catatan author di bagian Galley (pakai "Ganti galley yang ada"). Setelah galley diperbarui, artikel dianggap siap.</p>
                @endif
            @endif
        </x-panel>

        <x-panel title="Metadata artikel" icon="info">
            @if ($canEditProduction)
                <form method="POST" action="{{ route('journal.editorial.production.metadata.update', [$journal, $submission]) }}" class="space-y-2 px-3 py-2.5">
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
                    <x-button type="submit" variant="gold" size="sm">Simpan metadata</x-button>
                </form>
                @if (blank($meta?->doi) && filled($journal->doi_prefix))
                    <form method="POST" action="{{ route('journal.editorial.production.doi.generate', [$journal, $submission]) }}" class="border-t border-line bg-sand/40 px-3 py-2">
                        @csrf
                        <x-button type="submit" variant="outline" size="sm">Buat DOI otomatis</x-button>
                        <span class="ml-2 text-[11px] text-muted">Pola {{ $journal->doi_prefix }}/singkatan.tahun.nomor urut. DOI juga dibuat otomatis saat artikel dimasukkan ke edisi.</span>
                    </form>
                @endif
            @else
                <dl class="grid gap-x-3 gap-y-1.5 px-3 py-2.5 text-xs sm:grid-cols-2">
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
                        <form method="POST" action="{{ route('journal.editorial.production.doi.retry', [$journal, $submission]) }}" class="border-t border-line bg-sand/40 px-3 py-2">
                            @csrf
                            <x-button type="submit" variant="outline" size="sm">Coba lagi</x-button>
                            <span class="ml-2 text-[11px] text-muted">Mengirim ulang deposit DOI ke Crossref lewat antrean.</span>
                        </form>
                    @endif
                @endcan
            @endif
            @can('previewCrossrefXml', $submission)
                @if (filled($meta?->doi) && $submission->issueArticle)
                    <div class="border-t border-line bg-sand/40 px-3 py-2">
                        <a href="{{ route('journal.editorial.production.crossref-xml', [$journal, $submission]) }}" class="text-xs font-semibold text-gold-dark hover:underline">Lihat XML Crossref</a>
                        <span class="ml-2 text-[11px] text-muted">Pratinjau data yang dikirim ke Crossref; tidak mengirim apa pun.</span>
                    </div>
                @endif
            @endcan
        </x-panel>
    </div>

    <x-panel title="Kesiapan terbit" icon="check-circle">
        <ul class="divide-y divide-line">
            @foreach ($readiness['checks'] as $check)
                <li class="flex items-center gap-2 px-3 py-1.5 text-xs">
                    <x-icon :name="$check['ok'] ? 'check-circle' : 'alert-triangle'" class="h-3.5 w-3.5 shrink-0 {{ $check['ok'] ? 'text-ok' : 'text-warn' }}" />
                    <span class="{{ $check['ok'] ? 'text-ink' : 'text-ink/70' }}">{{ $check['label'] }}</span>
                </li>
            @endforeach
        </ul>
        <div class="border-t border-line bg-sand/40 px-3 py-2 text-xs">
            @if ($readiness['ready'])
                <x-badge tone="ok">Siap dijadwalkan</x-badge>
            @else
                <x-badge tone="warn">Belum siap dijadwalkan</x-badge>
            @endif
        </div>
    </x-panel>
</div>
