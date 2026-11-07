{{-- dashboard/reviewer.blade.php --}}

<x-layouts.app title="Dasbor" heading="Dasbor Reviewer">
    <x-stat-grid :stats="$stats" />

    <x-panel class="mt-6" title="Undangan dan review aktif" subtitle="Identitas penulis disembunyikan (double-blind).">
        @if (count($rows) === 0)
            <div class="p-5">
                <x-empty-state title="Tidak ada undangan atau review aktif">
                    Undangan review dan naskah yang sedang Anda telaah akan muncul di sini.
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
                    @php
                        $dueAt = $row->status === 'invited' ? $row->response_due_at : $row->deadline;
                        $href  = $row->status === 'invited' ? route('journal.review.invitations', $journal) : route('journal.review.show', [$journal, $row]);
                        $submission = $row->round->submission;
                    @endphp
                    <tr>
                        <td class="relative max-w-md px-5 py-4">
                            <x-due-flag :at="$dueAt" />
                            <a href="{{ $href }}" class="line-clamp-2 font-semibold text-ink hover:underline" title="{{ $submission->display_title }}">{{ $submission->display_title }}</a>
                            <div class="mt-1.5"><x-submission-id :id="$submission->id" /></div>
                        </td>
                        <td class="px-5 py-4">
                            @if ($row->status === 'invited')
                                <x-badge tone="warn" :dot="true">Menunggu jawaban</x-badge>
                            @else
                                <x-badge tone="gold" :dot="true">Sedang direview</x-badge>
                            @endif
                        </td>
                        <td class="px-5 py-4"><x-due-badge :at="$dueAt" /></td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-panel>
</x-layouts.app>
