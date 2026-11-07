{{-- dashboard/eic.blade.php --}}

<x-layouts.app title="Dasbor" heading="Dasbor Editor in Chief">
    <x-stat-grid :stats="$stats" />

    <x-panel class="mt-6" title="Antrean naskah" subtitle="Naskah yang menunggu tindakan Anda, diurutkan berdasarkan tenggat terdekat.">
        @if (count($queue) === 0)
            <div class="p-5">
                <x-empty-state title="Tidak ada naskah yang menunggu">
                    Naskah yang memerlukan tindakan Anda akan muncul di sini, diurutkan berdasarkan tenggat terdekat.
                </x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">ID</th>
                        <th scope="col" class="px-5 py-3">Judul</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Penulis</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Tahap</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Status</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Tenggat</th>
                    </tr>
                </x-slot:head>

                @foreach ($queue as $row)
                    <tr>
                        <td class="relative whitespace-nowrap px-5 py-4">
                            <x-due-flag :at="$row->due_at" />
                            <x-submission-id :id="$row->id" />
                        </td>
                        <td class="max-w-sm px-5 py-4"><a href="{{ route('journal.editorial.submissions.show', [$journal, $row->id]) }}" class="line-clamp-2 font-medium text-ink hover:underline" title="{{ $row->title }}">{{ $row->title }}</a><div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 md:hidden"><x-status-badge :status="$row->status" /><x-due-badge :at="$row->due_at" /><span class="text-xs text-muted">{{ $row->author_name }}</span></div></td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink/80">{{ $row->author_name }}</td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink/80">{{ \App\Enums\DeadlineStage::tryFrom($row->current_stage ?? '')?->label() ?? '-' }}</td>
                        <td class="hidden md:table-cell px-5 py-4"><x-status-badge :status="$row->status" /></td>
                        <td class="hidden md:table-cell px-5 py-4"><x-due-badge :at="$row->due_at" /></td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-panel>
</x-layouts.app>
