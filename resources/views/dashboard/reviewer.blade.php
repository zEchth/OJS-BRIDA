<x-layouts.app title="Dasbor" heading="Dasbor Reviewer">
    <x-stat-grid :stats="$stats" />

    <x-panel class="mt-6" title="Undangan dan review aktif" subtitle="Identitas penulis disembunyikan (double-blind).">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[11px] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th class="px-5 py-3">Naskah</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Tenggat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($rows as $row)
                        <tr class="hover:bg-cream/60">
                            <td class="max-w-md px-5 py-4">
                                <p class="font-semibold text-ink">{{ $row->title }}</p>
                                <p class="text-xs text-muted">BR-{{ $row->submission_id }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if ($row->status === 'invited')
                                    <x-badge tone="warn">Menunggu jawaban</x-badge>
                                @else
                                    <x-badge tone="gold">Sedang direview</x-badge>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <x-due-badge :at="$row->status === 'invited' ? $row->response_due_at : $row->deadline" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-5 py-10 text-center text-muted">Tidak ada undangan atau review aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-panel>
</x-layouts.app>