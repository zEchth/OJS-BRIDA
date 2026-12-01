{{-- admin/journals/show.blade.php -- Detail jurnal (hanya baca) dalam satu kartu "Data jurnal" yang dibagi per bagian
     dengan garis; perubahan lewat tombol Edit di kepala kartu (panel samping). --}}
@php
    $latest = $journal->latestAccreditation;
    $status = $latest?->status();
    $statusLabels = ['valid' => 'Berlaku', 'expiring' => 'Segera berakhir', 'expired' => 'Berakhir', 'incomplete' => 'Perlu dilengkapi'];
    $statusTones  = ['valid' => 'ok', 'expiring' => 'warn', 'expired' => 'bad', 'incomplete' => 'warn'];
    $date = fn ($value) => $value?->translatedFormat('j F Y');
    $heading = 'px-panel pt-4 text-sm font-bold text-ink';
@endphp

<x-layouts.app :title="$journal->name" heading="Detail Jurnal" :back="route('admin.journals.index')" back-label="daftar jurnal">
    <x-accreditation-alert :journal="$journal" class="mb-6" />

    <div x-data="{ editOpen: {{ $errors->any() ? 'true' : 'false' }} }">
        <x-panel title="Data jurnal">
            <x-slot:actions>
                <x-button type="button" variant="gold" size="sm" x-on:click="editOpen = true">
                    <x-icon name="pen-line" class="h-4 w-4" /> Edit
                </x-button>
            </x-slot:actions>

            <div class="divide-y divide-line-strong">
                <section aria-labelledby="data-identitas">
                    <h3 id="data-identitas" class="{{ $heading }}">Identitas jurnal</h3>
                    <dl class="grid gap-5 px-panel pb-panel pt-3 sm:grid-cols-2">
                        <x-detail-item label="Nama jurnal" :value="$journal->name" class="sm:col-span-2" />
                        <x-detail-item label="Singkatan" :value="$journal->abbreviation" />
                        <x-detail-item label="Alamat jurnal (slug)" :value="'/j/'.$journal->slug" />
                        <x-detail-item label="p-ISSN (cetak)" :value="$journal->issn" />
                        <x-detail-item label="e-ISSN (online)" :value="$journal->eissn" />
                        <x-detail-item label="Penerbit" :value="$journal->publisher" />
                    </dl>
                </section>

                <section id="akreditasi" aria-labelledby="data-akreditasi" class="scroll-mt-24">
                    <h3 id="data-akreditasi" class="{{ $heading }}">Akreditasi SINTA</h3>
                    @if ($latest)
                        <dl class="grid gap-5 px-panel pb-panel pt-3 sm:grid-cols-2">
                            <x-detail-item label="Peringkat">
                                {{ $latest->label }}
                                @if ($status) <x-badge class="ml-2" :tone="$statusTones[$status] ?? 'neutral'">{{ $statusLabels[$status] ?? $status }}</x-badge> @endif
                            </x-detail-item>
                            <x-detail-item label="Nomor SK" :value="$latest->sk_number" />
                            <x-detail-item label="Berlaku mulai" :value="$date($latest->valid_from)" />
                            <x-detail-item label="Berlaku sampai" :value="$date($latest->valid_until)" />
                            <x-detail-item label="Tautan profil SINTA" class="sm:col-span-2">
                                @if ($latest->sinta_url)
                                    <a href="{{ $latest->sinta_url }}" target="_blank" rel="noopener" class="font-semibold text-gold-dark underline-offset-4 hover:underline">{{ $latest->sinta_url }}</a>
                                @endif
                            </x-detail-item>
                        </dl>
                    @else
                        <p class="px-panel pb-panel pt-3 text-sm text-muted">Jurnal belum terakreditasi.</p>
                    @endif
                </section>

                <section aria-labelledby="data-konten">
                    <h3 id="data-konten" class="{{ $heading }}">Konten dan kontak</h3>
                    <dl class="space-y-5 px-panel pb-panel pt-3">
                        <x-detail-item label="Deskripsi jurnal"><span class="whitespace-pre-line">{{ $journal->description }}</span></x-detail-item>
                        <x-detail-item label="Fokus dan ruang lingkup"><span class="whitespace-pre-line">{{ $journal->focus_scope }}</span></x-detail-item>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-detail-item label="Email kontak" :value="$journal->contact_email" />
                            <x-detail-item label="Prefix DOI" :value="$journal->doi_prefix" />
                        </div>
                    </dl>
                </section>

                <section aria-labelledby="data-kebijakan">
                    <h3 id="data-kebijakan" class="{{ $heading }}">Kebijakan</h3>
                    <div class="grid gap-5 px-panel pb-panel pt-3 sm:grid-cols-2">
                        <x-journal-policy-info :show-description="false" />
                        <x-detail-item label="Penerimaan naskah">
                            <x-badge :tone="$journal->accepting_submissions ? 'ok' : 'bad'">{{ $journal->accepting_submissions ? 'Sedang menerima naskah' : 'Tidak menerima naskah' }}</x-badge>
                        </x-detail-item>
                        <x-detail-item label="Pendaftaran Author">
                            {{ $journal->allow_author_self_register ? 'Pengguna dapat mendaftar sendiri' : 'Menunggu persetujuan Admin Jurnal' }}
                        </x-detail-item>
                        <x-journal-license-info :journal="$journal" />
                    </div>
                </section>

                <section aria-labelledby="data-status">
                    <h3 id="data-status" class="{{ $heading }}">Status dan tampilan</h3>
                    <dl class="grid gap-5 px-panel pb-panel pt-3 sm:grid-cols-2">
                        <x-detail-item label="Status jurnal"><x-journal-status-badge :status="$journal->status" /></x-detail-item>
                        <x-detail-item label="Jurnal Unggulan" :value="$journal->is_featured ? 'Ya, tampil di beranda' : 'Tidak'" />
                    </dl>
                </section>
            </div>
        </x-panel>

        <x-side-panel model="editOpen" title="Ubah jurnal" :action="route('admin.journals.update', $journal)" method="PUT" submit="Simpan perubahan">
            @include('admin.journals._fields', ['journal' => $journal, 'inPanel' => true])
        </x-side-panel>
    </div>
</x-layouts.app>
