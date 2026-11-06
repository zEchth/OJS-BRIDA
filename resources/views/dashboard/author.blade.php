<x-layouts.app title="Dasbor" heading="Dasbor">
    <x-slot:actions>
        <x-button variant="gold" size="sm" disabled title="Tersedia di Fase 4">Kirim Naskah</x-button>
    </x-slot:actions>

    <x-stat-grid :stats="$stats" />

    <x-panel class="mt-6" title="Naskah terbaru">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[11px] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th class="px-5 py-3">ID</th>
                        <th class="px-5 py-3">Judul</th>
                        <th class="px-5 py-3">Jurnal</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Diperbarui</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($rows as $row)
                        <tr class="hover:bg-cream/60">
                            <td class="whitespace-nowrap px-5 py-4 font-semibold text-ink">BR-{{ $row->id }}</td>
                            <td class="max-w-sm px-5 py-4 text-ink">{{ $row->title }}</td>
                            <td class="px-5 py-4 text-ink/80">{{ $row->journal_name }}</td>
                            <td class="px-5 py-4"><x-status-badge :status="$row->status" /></td>
                            <td class="whitespace-nowrap px-5 py-4 text-ink/80">{{ \Illuminate\Support\Carbon::parse($row->updated_at)->translatedFormat('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-muted">Anda belum mengirim naskah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-panel>
</x-layouts.app>