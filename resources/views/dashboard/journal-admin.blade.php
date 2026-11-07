{{-- dashboard/journal-admin.blade.php --}}

<x-layouts.app title="Dasbor" heading="Dasbor Admin Jurnal">
    <x-stat-grid :stats="$stats" />

    @php $journal = $activeAssignment?->journal; @endphp

    <x-panel class="mt-6" title="Permintaan peran menunggu persetujuan" subtitle="Pengguna yang mendaftar sendiri dan menunggu persetujuan Anda.">
        @if ($journal)
            <x-slot:actions>
                <a href="{{ route('journal.manage.members.index', [$journal, 'status' => 'pending']) }}"
                   class="group inline-flex items-center gap-1.5 rounded text-sm font-semibold text-gold-dark transition hover:text-gold focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50">
                    Kelola semua
                    <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
            </x-slot:actions>
        @endif

        @if (count($pending) === 0)
            <div class="p-5">
                <x-empty-state title="Tidak ada permintaan yang menunggu">
                    Permintaan peran dari pengguna yang mendaftar sendiri akan muncul di sini untuk Anda setujui.
                </x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">Pengguna</th>
                        <th scope="col" class="px-5 py-3">Peran diminta</th>
                        <th scope="col" class="px-5 py-3">Diajukan</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($pending as $row)
                    <tr>
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-navy text-xs font-bold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($row->name, 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-ink">{{ $row->name }}</p>
                                    <p class="truncate text-xs text-ink/70">{{ $row->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4"><x-badge tone="gold">{{ $row->role_name }}</x-badge></td>
                        <td class="whitespace-nowrap px-5 py-4 tabular-nums text-ink/80">{{ \Illuminate\Support\Carbon::parse($row->assigned_at)->translatedFormat('d M Y') }}</td>
                        <td class="px-5 py-4 text-right">
                            @if ($journal)
                                <x-button variant="soft" size="xs" :href="route('journal.manage.members.index', [$journal, 'status' => 'pending'])">Tinjau</x-button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-panel>
</x-layouts.app>
