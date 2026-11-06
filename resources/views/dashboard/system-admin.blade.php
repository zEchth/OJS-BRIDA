<x-layouts.app title="Dasbor" heading="Dasbor">
    <x-slot:actions>
        <x-button variant="gold" size="sm" :href="route('admin.journals.create')">
            <x-icon name="plus" class="h-4 w-4" /> Tambah Jurnal Baru
        </x-button>
    </x-slot:actions>

    <x-stat-grid :stats="$stats" />

    <x-panel class="mt-6" title="Jurnal" :subtitle="'Menampilkan '.$journals->count().' dari '.number_format($totalJournals, 0, ',', '.').' jurnal'">
        <x-slot:actions>
            <a href="{{ route('admin.journals.index') }}" class="text-sm font-semibold text-gold hover:text-gold-dark">Kelola semua jurnal →</a>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[11px] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th class="px-5 py-3">Nama jurnal / ISSN</th>
                        <th class="px-5 py-3">Editor in Chief</th>
                        <th class="px-5 py-3">Journal Manager</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Artikel</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($journals as $journal)
                        @php
                            $people  = $staff->get($journal->id, collect());
                            $eic     = $people->where('slug', 'eic')->pluck('name')->join(', ');
                            $manager = $people->where('slug', 'journal_admin')->pluck('name')->join(', ');
                            $issn    = $journal->eissn ? 'e-ISSN: '.$journal->eissn : ($journal->issn ? 'ISSN: '.$journal->issn : 'ISSN belum diisi');
                        @endphp
                        <tr class="hover:bg-cream/60">
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.journals.edit', $journal) }}" class="font-semibold text-ink hover:text-gold-dark">{{ $journal->name }}</a>
                                <p class="text-xs text-muted">{{ $issn }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if ($eic) {{ $eic }} @else <x-badge tone="neutral">Belum ditugaskan</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">
                                @if ($manager) {{ $manager }} @else <x-badge tone="warn">Belum ditetapkan</x-badge> @endif
                            </td>
                            <td class="px-5 py-4"><x-journal-status-badge :status="$journal->status" /></td>
                            <td class="px-5 py-4 text-right font-semibold">{{ number_format($published->get($journal->id, 0), 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-muted">Belum ada jurnal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-panel>
</x-layouts.app>