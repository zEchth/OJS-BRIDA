{{-- manage/accepted.blade.php: Admin Jurnal tidak membuka isi naskah; hanya identitas, status, dan aksi menghentikan. --}}
<x-layouts.app title="Naskah Diterima" heading="Naskah Diterima">
    @php $hasFilter = request()->filled('q') || request()->filled('status'); @endphp

    @if ($errors->has('termination') || $errors->has('termination_reason'))
        <x-alert type="error" class="mb-6">{{ $errors->first('termination') ?: $errors->first('termination_reason') }}</x-alert>
    @endif

    <p class="mb-4 max-w-3xl text-sm text-ink/80">
        Naskah yang sudah diterima dan belum terbit. Anda tidak membuka isi naskah di sini; satu-satunya tindakan adalah menghentikan naskah bermasalah dengan alasan tercatat.
    </p>

    <form method="GET" action="{{ route('journal.manage.accepted.index', $journal) }}" class="flex flex-wrap items-end gap-3">
        <x-search-field size="compact" class="flex-1 basis-64 border-line-strong!" placeholder="Cari judul naskah..." />
        <div class="w-full sm:w-52">
            <x-select size="compact" name="status" aria-label="Status" standalone class="border-line-strong!" :value="request('status')" placeholder="Semua status" :options="$statuses" />
        </div>
        @if ($hasFilter)
            <x-button variant="ghost" size="sm" :href="route('journal.manage.accepted.index', $journal)">Reset</x-button>
        @endif
        <x-button type="submit" variant="gold" size="sm">Terapkan</x-button>
    </form>

    <x-panel class="mt-4">
        @if ($submissions->isEmpty())
            <div class="p-5">
                <x-empty-state :title="$hasFilter ? 'Tidak ada naskah yang sesuai' : 'Belum ada naskah yang diterima'">
                    {{ $hasFilter ? 'Ubah kata kunci atau reset filter agar hasilnya lebih luas.' : 'Naskah yang sudah diterima EIC dan belum terbit akan tampil di sini.' }}
                </x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">Naskah</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3">Edisi</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($submissions as $submission)
                    <tr>
                        <td class="px-5 py-4">
                            <x-submission-id :id="$submission->id" />
                            <p class="mt-0.5 font-semibold text-ink">{{ $submission->display_title }}</p>
                            @if ($submission->section)
                                <p class="text-xs text-ink/70">{{ $submission->section->name }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4"><x-status-badge :status="$submission->status->value" /></td>
                        <td class="px-5 py-4 text-ink/80">{{ $submission->issueArticle?->issue?->label() ?? 'Belum masuk edisi' }}</td>
                        <td class="px-5 py-4 text-right" x-data="{ terminateOpen: false }" x-on:keydown.escape.window="terminateOpen = false">
                            @can('terminate', $submission)
                                <x-button type="button" variant="danger" size="sm" x-on:click="terminateOpen = true">Hentikan</x-button>

                                <x-form-modal model="terminateOpen" title="Hentikan naskah {{ $submission->display_id }}"
                                              :action="route('journal.manage.accepted.terminate', [$journal, $submission])" submit="Hentikan naskah" variant="danger"
                                              confirm="Hentikan naskah ini? Naskah dikeluarkan dari edisi dan tugas copyediting dibatalkan. Tindakan ini tidak dapat dibatalkan.">
                                    <p class="text-left text-sm text-ink/80">{{ $submission->display_title }}</p>
                                    <x-textarea size="compact" name="termination_reason" label="Alasan penghentian" required rows="4" maxlength="2000" hint="Alasan ini dicatat di riwayat dan dikirim ke author." />
                                </x-form-modal>
                            @else
                                <span class="text-xs text-muted">Tidak tersedia</span>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-panel>

    <div class="mt-4">{{ $submissions->links() }}</div>
</x-layouts.app>
