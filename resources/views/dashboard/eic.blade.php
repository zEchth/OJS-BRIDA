<x-layouts.app title="Dasbor" heading="Dasbor Editor in Chief">
    <x-stat-grid :stats="$stats" />

    <x-panel class="mt-6" title="Antrean naskah" subtitle="Naskah yang menunggu tindakan Anda, diurutkan berdasarkan tenggat terdekat.">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[11px] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th class="px-5 py-3">ID</th>
                        <th class="px-5 py-3">Judul</th>
                        <th class="px-5 py-3">Penulis</th>
                        <th class="px-5 py-3">Tahap</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Tenggat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($queue as $row)
                        <tr class="hover:bg-cream/60">
                            <td class="whitespace-nowrap px-5 py-4 font-semibold text-ink">BR-{{ $row->id }}</td>
                            <td class="max-w-sm px-5 py-4 text-ink">{{ $row->title }}</td>
                            <td class="px-5 py-4 text-ink/80">{{ $row->author_name }}</td>
                            <td class="px-5 py-4 text-ink/80">{{ \App\Enums\DeadlineStage::tryFrom($row->current_stage ?? '')?->label() ?? '-' }}</td>
                            <td class="px-5 py-4"><x-status-badge :status="$row->status" /></td>
                            <td class="px-5 py-4"><x-due-badge :at="$row->due_at" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-muted">Tidak ada naskah yang menunggu.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-panel>
</x-layouts.app>