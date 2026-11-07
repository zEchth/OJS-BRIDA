{{-- dashboard/author.blade.php --}}

<x-layouts.app title="Dasbor" heading="Dasbor">
    <x-slot:actions>
        <x-button variant="gold" size="sm" :href="route('wizard.create')">Kirim Naskah</x-button>
    </x-slot:actions>

    <x-stat-grid :stats="$stats" />

    <x-panel class="mt-6" title="Naskah terbaru">
        @if (count($rows) === 0)
            <div class="p-5">
                <x-empty-state title="Belum ada naskah">
                    Anda belum mengirim naskah. Naskah yang Anda kirim akan tampil di sini beserta statusnya.
                </x-empty-state>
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

                @foreach ($rows as $row)
                    @php $updated = \Illuminate\Support\Carbon::parse($row->updated_at); @endphp
                    <tr>
                        <td class="whitespace-nowrap px-5 py-4"><x-submission-id :id="$row->id" /></td>
                        <td class="max-w-sm px-5 py-4"><a href="{{ route('submissions.show', $row->id) }}" class="line-clamp-2 font-medium text-ink hover:underline" title="{{ $row->title }}">{{ $row->title !== '' ? $row->title : '(Draft tanpa judul)' }}</a><div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 md:hidden"><x-status-badge :status="$row->status" /><span class="text-xs text-muted">{{ $row->journal_name }}</span></div></td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink/80">{{ $row->journal_name }}</td>
                        <td class="hidden md:table-cell px-5 py-4"><x-status-badge :status="$row->status" /></td>
                        <td class="hidden md:table-cell whitespace-nowrap px-5 py-4">
                            <p class="tabular-nums text-ink/80">{{ \App\Support\Wita::date($updated, 'd M Y') }}</p>
                            <p class="text-xs text-muted">{{ $updated->diffForHumans() }}</p>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-panel>
</x-layouts.app>
