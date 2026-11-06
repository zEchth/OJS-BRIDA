<x-layouts.app title="Dasbor" heading="Dasbor Admin Jurnal">
    <x-stat-grid :stats="$stats" />

    @php $journal = $activeAssignment?->journal; @endphp

    <x-panel class="mt-6" title="Permintaan peran menunggu persetujuan" subtitle="Pengguna yang mendaftar sendiri dan menunggu persetujuan Anda.">
        @if ($journal)
            <x-slot:actions>
                <a href="{{ route('journal.manage.members.index', [$journal, 'status' => 'pending']) }}" class="text-sm font-semibold text-gold hover:text-gold-dark">Kelola semua →</a>
            </x-slot:actions>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[11px] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th class="px-5 py-3">Pengguna</th>
                        <th class="px-5 py-3">Peran diminta</th>
                        <th class="px-5 py-3">Diajukan</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($pending as $row)
                        <tr class="hover:bg-cream/60">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $row->name }}</p>
                                <p class="text-xs text-muted">{{ $row->email }}</p>
                            </td>
                            <td class="px-5 py-4"><x-badge tone="gold">{{ $row->role_name }}</x-badge></td>
                            <td class="px-5 py-4 text-ink/80">{{ \Illuminate\Support\Carbon::parse($row->assigned_at)->translatedFormat('d M Y') }}</td>
                            <td class="px-5 py-4 text-right">
                                @if ($journal)
                                    <a href="{{ route('journal.manage.members.index', [$journal, 'status' => 'pending']) }}" class="text-xs font-semibold text-gold hover:text-gold-dark">Tinjau</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-muted">Tidak ada permintaan yang menunggu.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-panel>
</x-layouts.app>