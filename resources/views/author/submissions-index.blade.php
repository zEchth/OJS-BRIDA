{{-- author/submissions-index.blade.php -- Naskah Saya: daftar naskah milik author. --}}
<x-layouts.app title="Naskah Saya" heading="Naskah Saya">
    <x-slot:actions>
        <x-button variant="gold" size="sm" :href="route('wizard.create')">Kirim Naskah</x-button>
    </x-slot:actions>

    <x-panel>
        <form method="GET" action="{{ route('submissions.index') }}" class="flex flex-wrap items-end gap-3 border-b border-line p-5">
            <div class="w-full sm:w-64">
                <x-select name="status" label="Status" :options="$statusOptions" :value="$status?->value" placeholder="Semua status" />
            </div>
            <x-button type="submit" variant="outline">Terapkan</x-button>
            @if ($status)
                <a href="{{ route('submissions.index') }}" class="pb-2 text-xs font-semibold text-gold-dark hover:underline">Hapus filter</a>
            @endif
        </form>

        @if ($submissions->isEmpty())
            <div class="p-5">
                @if ($status)
                    <x-empty-state title="Tidak ada naskah dengan status ini" icon="search-x">
                        Coba ubah atau hapus filter status.
                    </x-empty-state>
                @else
                    <x-empty-state title="Belum ada naskah" icon="file-text">
                        Naskah yang Anda kirim akan tampil di sini beserta statusnya.
                        <x-slot:actions>
                            <x-button variant="gold" :href="route('wizard.create')">Kirim Naskah</x-button>
                        </x-slot:actions>
                    </x-empty-state>
                @endif
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">ID</th>
                        <th scope="col" class="px-5 py-3">Judul</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Jurnal</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Status</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Diperbarui</th>
                    </tr>
                </x-slot:head>

                @foreach ($submissions as $submission)
                    <tr>
                        <td class="whitespace-nowrap px-5 py-4"><x-submission-id :id="$submission->id" /></td>
                        <td class="max-w-sm px-5 py-4">
                            <a href="{{ route('submissions.show', $submission) }}" class="line-clamp-2 font-medium text-ink hover:underline" title="{{ $submission->display_title }}">{{ $submission->display_title }}</a>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 md:hidden"><x-status-badge :status="$submission->status->value" /><span class="text-xs text-muted">{{ $submission->journal->name }}</span></div></td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink/80">{{ $submission->journal->name }}</td>
                        <td class="hidden md:table-cell px-5 py-4"><x-status-badge :status="$submission->status->value" /></td>
                        <td class="hidden md:table-cell whitespace-nowrap px-5 py-4">
                            <p class="tabular-nums text-ink/80">{{ \App\Support\Wita::date($submission->updated_at, 'd M Y') }}</p>
                            <p class="text-xs text-muted">{{ $submission->updated_at->diffForHumans() }}</p>
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm text-muted">
                <span>Menampilkan {{ $submissions->firstItem() }}–{{ $submissions->lastItem() }} dari {{ $submissions->total() }}</span>
                {{ $submissions->links() }}
            </div>
        @endif
    </x-panel>
</x-layouts.app>
