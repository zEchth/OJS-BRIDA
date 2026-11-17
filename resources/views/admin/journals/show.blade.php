{{-- admin/journals/show.blade.php -- Detail jurnal (hanya baca). Perubahan dilakukan lewat tombol Edit (panel samping). --}}
@php
    $latest = $journal->latestAccreditation;
    $status = $latest?->status();
    $statusLabels = ['valid' => 'Berlaku', 'expiring' => 'Segera berakhir', 'expired' => 'Berakhir', 'incomplete' => 'Perlu dilengkapi'];
    $statusTones  = ['valid' => 'ok', 'expiring' => 'warn', 'expired' => 'bad', 'incomplete' => 'warn'];
    $date = fn ($value) => $value?->translatedFormat('j F Y');
@endphp

<x-layouts.app :title="$journal->name" heading="Detail Jurnal">
    <x-slot:actions>
        <div class="flex items-center gap-2">
            <x-button variant="outline" size="sm" :href="route('admin.journals.index')">Kembali</x-button>
            <x-button type="button" variant="gold" size="sm" x-on:click="$dispatch('open-edit')">
                <x-icon name="pen-line" class="h-4 w-4" /> Edit
            </x-button>
        </div>
    </x-slot:actions>

    <x-accreditation-alert :journal="$journal" class="mb-6" />

    <div class="space-y-6" x-data="{ editOpen: {{ $errors->any() ? 'true' : 'false' }} }" x-on:open-edit.window="editOpen = true">
        <x-panel title="Identitas jurnal" subtitle="Nama, nomor ISSN, akreditasi, dan penerbit.">
            <dl class="grid gap-5 p-5 sm:grid-cols-2">
                <x-detail-item label="Nama jurnal" :value="$journal->name" class="sm:col-span-2" />
                <x-detail-item label="Singkatan" :value="$journal->abbreviation" />
                <x-detail-item label="Alamat jurnal (slug)" :value="'/j/'.$journal->slug" />
                <x-detail-item label="p-ISSN (cetak)" :value="$journal->issn" />
                <x-detail-item label="e-ISSN (online)" :value="$journal->eissn" />
                <x-detail-item label="Penerbit" :value="$journal->publisher" />
            </dl>
        </x-panel>

        <x-panel id="akreditasi" title="Akreditasi SINTA" class="scroll-mt-24">
            @if ($latest)
                <dl class="grid gap-5 p-5 sm:grid-cols-2">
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
                <p class="p-5 text-sm text-muted">Jurnal belum terakreditasi.</p>
            @endif
        </x-panel>

        <x-panel title="Konten dan kontak" subtitle="Ditampilkan pada halaman publik jurnal.">
            <dl class="space-y-5 p-5">
                <x-detail-item label="Deskripsi jurnal"><span class="whitespace-pre-line">{{ $journal->description }}</span></x-detail-item>
                <x-detail-item label="Fokus dan ruang lingkup"><span class="whitespace-pre-line">{{ $journal->focus_scope }}</span></x-detail-item>
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-detail-item label="Email kontak" :value="$journal->contact_email" />
                    <x-detail-item label="Situs web" :value="$journal->website" />
                    <x-detail-item label="Prefix DOI" :value="$journal->doi_prefix" />
                </div>
            </dl>
        </x-panel>

        <x-panel title="Kebijakan" subtitle="Akses, peer review, dan pendaftaran Author.">
            <div class="grid gap-5 p-5 sm:grid-cols-2">
                <x-journal-policy-info />
                <x-detail-item label="Penerimaan naskah">
                    <x-badge :tone="$journal->accepting_submissions ? 'ok' : 'bad'">{{ $journal->accepting_submissions ? 'Sedang menerima naskah' : 'Tidak menerima naskah' }}</x-badge>
                </x-detail-item>
                <x-detail-item label="Pendaftaran Author">
                    {{ $journal->allow_author_self_register ? 'Pengguna dapat mendaftar sendiri' : 'Menunggu persetujuan Admin Jurnal' }}
                </x-detail-item>
            </div>
        </x-panel>

        <x-panel title="Status dan tampilan" subtitle="Menentukan apakah jurnal tampil di situs publik.">
            <dl class="grid gap-5 p-5 sm:grid-cols-2">
                <x-detail-item label="Status jurnal"><x-journal-status-badge :status="$journal->status" /></x-detail-item>
                <x-detail-item label="Jurnal Unggulan" :value="$journal->is_featured ? 'Ya, tampil di beranda' : 'Tidak'" />
            </dl>
        </x-panel>

        <x-side-panel model="editOpen" title="Ubah jurnal" :action="route('admin.journals.update', $journal)" method="PUT" submit="Simpan perubahan">
            @include('admin.journals._fields', ['journal' => $journal, 'inPanel' => true])
        </x-side-panel>
    </div>
</x-layouts.app>
