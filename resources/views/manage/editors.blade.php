{{-- manage/editors.blade.php: Admin Jurnal tidak membuka isi naskah; hanya identitas, status, Section Editor, dan aksi mengganti. --}}
<x-layouts.app title="Penugasan Editor" heading="Penugasan Editor">
    @if ($errors->has('section_editor_id'))
        <x-alert type="error" class="mb-6">{{ $errors->first('section_editor_id') }}</x-alert>
    @endif

    <p class="mb-4 max-w-3xl text-sm text-ink/80">
        Naskah berjalan beserta Section Editor yang bertugas. Anda tidak membuka isi naskah di sini; tindakannya hanya mengganti Section Editor bila yang bertugas berhalangan. Review yang sedang berjalan ditangani Section Editor baru.
    </p>

    <form method="GET" action="{{ route('journal.manage.editors.index', $journal) }}" class="flex flex-wrap items-end gap-3">
        <x-search-field size="compact" class="flex-1 basis-64 border-line-strong!" placeholder="Cari judul naskah..." />
        @if (request()->filled('q'))
            <x-button variant="ghost" size="sm" :href="route('journal.manage.editors.index', $journal)">Reset</x-button>
        @endif
        <x-button type="submit" variant="gold" size="sm">Cari</x-button>
    </form>

    <x-panel class="mt-4">
        @if ($submissions->isEmpty())
            <div class="p-5">
                <x-empty-state :title="request()->filled('q') ? 'Tidak ada naskah yang sesuai' : 'Belum ada naskah berjalan'">
                    Naskah yang sudah ditugaskan ke Section Editor dan belum selesai akan tampil di sini.
                </x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">Naskah</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3">Section Editor</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($submissions as $submission)
                    <tr>
                        <td class="px-5 py-4">
                            <x-submission-id :id="$submission->id" />
                            <p class="mt-0.5 font-semibold text-ink">{{ $submission->display_title }}</p>
                            <p class="text-xs text-ink/70">{{ $submission->section->name }}</p>
                        </td>
                        <td class="px-5 py-4"><x-status-badge :status="$submission->status->value" /></td>
                        <td class="px-5 py-4 text-ink/80">{{ $submission->sectionEditor->name }}</td>
                        <td class="px-5 py-4 text-right" x-data="{ reassignOpen: {{ old('submission_marker') == $submission->id && $errors->any() ? 'true' : 'false' }} }" x-on:keydown.escape.window="reassignOpen = false">
                            @can('reassignSectionEditor', $submission)
                                @if (($candidates[$submission->id] ?? []) === [])
                                    <span class="text-xs text-muted">Tidak ada pengganti</span>
                                @else
                                    <x-button type="button" variant="outline" size="sm" x-on:click="reassignOpen = true">Ganti</x-button>

                                    <x-form-modal model="reassignOpen" title="Ganti Section Editor {{ $submission->display_id }}"
                                                  :action="route('journal.manage.editors.update', [$journal, $submission])" submit="Ganti Section Editor"
                                                  confirm="Ganti Section Editor naskah ini? Section Editor sekarang kehilangan akses.">
                                        <p class="text-left text-sm text-ink/80">{{ $submission->display_title }}</p>
                                        <p class="text-left text-xs text-muted">Saat ini: {{ $submission->sectionEditor->name }}</p>
                                        <input type="hidden" name="submission_marker" value="{{ $submission->id }}">
                                        <x-select size="compact" name="section_editor_id" label="Section Editor pengganti" required :options="$candidates[$submission->id]" placeholder="Pilih Section Editor" />
                                    </x-form-modal>
                                @endif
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
