{{-- dashboard/system-admin.blade.php --}}

<x-layouts.app title="Dasbor" heading="Dasbor">
    <x-slot:actions>
        <x-button variant="gold" size="sm" :href="route('admin.journals.create')">
            <x-icon name="plus" class="h-4 w-4" /> Tambah Jurnal Baru
        </x-button>
    </x-slot:actions>

    <x-stat-grid :stats="$stats" />

    <x-panel class="mt-6" title="Jurnal" :subtitle="'Menampilkan '.$journals->count().' dari '.number_format($totalJournals, 0, ',', '.').' jurnal'">
        <x-slot:actions>
            <a href="{{ route('admin.journals.index') }}"
               class="group inline-flex items-center gap-1.5 rounded text-sm font-semibold text-gold-dark transition hover:text-gold focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50">
                Kelola semua jurnal
                <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </a>
        </x-slot:actions>

        @if ($journals->isEmpty())
            <div class="p-5">
                <x-empty-state title="Belum ada jurnal">
                    Tambahkan jurnal pertama untuk mulai mengelola naskah dan penerbitan.
                    <x-slot:actions>
                        <x-button variant="gold" size="sm" :href="route('admin.journals.create')">
                            <x-icon name="plus" class="h-4 w-4" /> Tambah Jurnal Baru
                        </x-button>
                    </x-slot:actions>
                </x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">Nama jurnal / ISSN</th>
                        <th scope="col" class="px-5 py-3">Editor in Chief</th>
                        <th scope="col" class="px-5 py-3">Journal Manager</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right">Artikel</th>
                    </tr>
                </x-slot:head>

                @foreach ($journals as $journal)
                    @php
                        $people  = $staff->get($journal->id, collect());
                        $eic     = $people->where('slug', 'eic')->pluck('name')->join(', ');
                        $manager = $people->where('slug', 'journal_admin')->pluck('name')->join(', ');
                        $issn    = $journal->eissn ? 'e-ISSN: '.$journal->eissn : ($journal->issn ? 'ISSN: '.$journal->issn : 'ISSN belum diisi');
                    @endphp
                    <tr>
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">
                                <x-journal-avatar :journal="$journal" />
                                <div class="min-w-0">
                                    <a href="{{ route('admin.journals.edit', $journal) }}" class="font-semibold text-ink transition hover:text-gold-dark focus:outline-none focus-visible:underline">{{ $journal->name }}</a>
                                    <p class="mt-0.5 text-xs tabular-nums text-muted">{{ $issn }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            @if ($eic)
                                <span class="block max-w-[14rem] truncate" title="{{ $eic }}">{{ $eic }}</span>
                            @else
                                <x-badge tone="neutral">Belum ditugaskan</x-badge>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            @if ($manager)
                                <span class="block max-w-[14rem] truncate" title="{{ $manager }}">{{ $manager }}</span>
                            @else
                                <x-badge tone="warn">Belum ditetapkan</x-badge>
                            @endif
                        </td>
                        <td class="px-5 py-4"><x-journal-status-badge :status="$journal->status" /></td>
                        <td class="px-5 py-4 text-right font-semibold tabular-nums">{{ number_format($published->get($journal->id, 0), 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-panel>
</x-layouts.app>
