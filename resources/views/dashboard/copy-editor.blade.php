{{-- dashboard/copy-editor.blade.php --}}

<x-layouts.app title="Dasbor" heading="Dasbor Copy Editor">
    <x-stat-grid :stats="$stats" />

    <x-panel class="mt-6" title="Penugasan copyediting" subtitle="Penugasan yang belum selesai, diurutkan berdasarkan tenggat terdekat.">
        @if (count($rows) === 0)
            <div class="p-5">
                <x-empty-state title="Tidak ada penugasan aktif">
                    Penugasan copyediting yang belum selesai akan muncul di sini, diurutkan berdasarkan tenggat terdekat.
                </x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">Naskah</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3">Tenggat</th>
                    </tr>
                </x-slot:head>

                @foreach ($rows as $row)
                    <tr>
                        <td class="relative max-w-md px-5 py-4">
                            <x-due-flag :at="$row->due_date" />
                            <a href="{{ route('journal.copyediting.show', [$activeAssignment->journal, $row->submission_id]) }}" class="line-clamp-2 font-semibold text-ink hover:underline" title="{{ $row->title }}">{{ $row->title }}</a>
                            <div class="mt-1.5"><x-submission-id :id="$row->submission_id" /></div>
                        </td>
                        <td class="px-5 py-4">
                            @if ($row->status === 'assigned')
                                <x-badge tone="warn" :dot="true">Baru ditugaskan</x-badge>
                            @else
                                <x-badge tone="gold" :dot="true">Dikerjakan</x-badge>
                            @endif
                        </td>
                        <td class="px-5 py-4"><x-due-badge :at="$row->due_date" /></td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-panel>
</x-layouts.app>
