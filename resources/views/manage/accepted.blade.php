{{-- manage/accepted.blade.php: Admin Jurnal tidak membuka isi naskah; hanya identitas, status, dan aksi menghentikan. --}}
<x-layouts.app title="Naskah Diterima" heading="Naskah">
    <x-manage-submission-tabs :journal="$journal" active="accepted" />

    @php $hasFilter = request()->filled('q') || request()->filled('status'); @endphp

    @if ($errors->has('termination') || $errors->has('termination_reason'))
        <x-alert type="error" class="mb-6">{{ $errors->first('termination') ?: $errors->first('termination_reason') }}</x-alert>
    @endif

    <x-panel title="Naskah diterima">
        <x-table-toolbar>
            <form method="GET" data-auto-submit action="{{ route('journal.manage.accepted.index', $journal) }}" class="flex flex-wrap items-end gap-3">
                <x-search-field size="compact" class="flex-1 basis-64 border-line-strong!" placeholder="Cari judul naskah..." />
                <div class="w-full sm:w-52">
                    <x-select size="compact" name="status" aria-label="Status" standalone class="border-line-strong!" :value="request('status')" placeholder="Semua status" :options="$statuses" />
                </div>
                @if ($hasFilter)
                    <x-button variant="ghost" size="sm" :href="route('journal.manage.accepted.index', $journal)">Reset</x-button>
                @endif
            </form>
        </x-table-toolbar>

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
                                <p class="text-xs text-ink-soft">{{ $submission->section->name }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4"><x-status-badge :status="$submission->status->value" /></td>
                        <td class="px-5 py-4 text-ink-soft">{{ $submission->issueArticle?->issue?->label() ?? 'Belum masuk edisi' }}</td>
                        <td class="px-5 py-4 text-right" x-data="{ terminateOpen: false }" x-on:keydown.escape.window="terminateOpen = false">
                            @can('terminate', $submission)
                                <x-button type="button" variant="danger" size="sm" x-on:click="terminateOpen = true">Hentikan</x-button>

                                <x-form-modal model="terminateOpen" title="Hentikan naskah {{ $submission->display_id }}" :subtitle="$submission->display_title"
                                              :action="route('journal.manage.accepted.terminate', [$journal, $submission])" submit="Hentikan naskah" variant="danger"
                                              confirm="Hentikan naskah ini? Naskah dikeluarkan dari edisi dan tugas copyediting dibatalkan. Tindakan ini tidak dapat dibatalkan.">
                                    <x-termination-guidance />
                                    <x-textarea size="compact" name="termination_reason" label="Alasan penghentian" required rows="4" maxlength="2000" hint="Alasan ini dicatat di riwayat dan dikirim ke author." />
                                </x-form-modal>
                            @else
                                <span class="text-xs text-muted">Tidak tersedia</span>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-table>

            @if ($submissions->hasPages())
                <div class="border-t border-line px-5 py-3">{{ $submissions->links() }}</div>
            @endif
        @endif
    </x-panel>
</x-layouts.app>
