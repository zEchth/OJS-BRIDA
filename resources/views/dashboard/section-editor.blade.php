{{-- dashboard/section-editor.blade.php --}}

<x-layouts.app title="Dasbor" heading="Dasbor Section Editor">
    <x-stat-grid :stats="$stats" />

    <x-panel class="mt-6" title="Naskah yang ditugaskan kepada saya" subtitle="Diurutkan berdasarkan tenggat terdekat.">
        @if (count($queue) === 0)
            <div class="p-5">
                <x-empty-state title="Belum ada naskah yang ditugaskan">
                    Naskah yang ditugaskan kepada Anda akan muncul di sini, diurutkan berdasarkan tenggat terdekat.
                </x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">ID</th>
                        <th scope="col" class="px-5 py-3">Judul</th>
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
                        <td class="max-w-sm px-5 py-4"><a href="{{ route('journal.editorial.assigned.show', [$journal, $row]) }}" class="line-clamp-2 font-medium text-ink hover:underline" title="{{ $row->display_title }}">{{ $row->display_title }}</a><div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 md:hidden"><x-status-badge :status="$row->status->value" />@if (in_array($row->id, $readyIds, true))<x-badge tone="ok" :dot="true">Siap dievaluasi</x-badge>@endif<x-due-badge :at="$row->due_at" /></div></td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink/80">{{ \App\Enums\DeadlineStage::tryFrom($row->current_stage ?? '')?->label() ?? '-' }}</td>
                        <td class="hidden md:table-cell px-5 py-4">
                            <x-status-badge :status="$row->status->value" />
                            @if (in_array($row->id, $readyIds, true))
                                <x-badge tone="ok" :dot="true" class="mt-1">Siap dievaluasi</x-badge>
                            @endif
                        </td>
                        <td class="hidden md:table-cell px-5 py-4"><x-due-badge :at="$row->due_at" /></td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-panel>
</x-layouts.app>
