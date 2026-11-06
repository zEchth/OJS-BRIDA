<x-layouts.app title="Pengaturan" heading="Pengaturan">
    <x-settings-tabs active="roles" />

    <div class="grid gap-6 xl:grid-cols-5">
        {{-- Daftar peran saya --}}
        <x-panel class="xl:col-span-3" title="Peran saya" subtitle="Peran yang aktif dapat dipilih lewat kartu pengguna di sidebar.">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-sand text-[11px] font-bold uppercase tracking-wide text-ink/80">
                        <tr>
                            <th class="px-5 py-3">Peran</th>
                            <th class="px-5 py-3">Jurnal</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Sejak</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($mine as $row)
                            @php
                                $statusMap = [
                                    'active'   => ['Aktif', 'ok'],
                                    'pending'  => ['Menunggu persetujuan', 'warn'],
                                    'inactive' => ['Nonaktif', 'neutral'],
                                ];
                                [$statusLabel, $statusTone] = $statusMap[$row->status] ?? [$row->status, 'neutral'];
                            @endphp
                            <tr class="hover:bg-cream/60">
                                <td class="px-5 py-4 font-semibold text-ink">{{ $row->role->name }}</td>
                                <td class="px-5 py-4 text-ink/80">{{ $row->journal?->name ?? 'Seluruh sistem' }}</td>
                                <td class="px-5 py-4"><x-badge :tone="$statusTone">{{ $statusLabel }}</x-badge></td>
                                <td class="whitespace-nowrap px-5 py-4 text-ink/80">{{ $row->assigned_at->translatedFormat('d M Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-muted">Anda belum memiliki peran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-panel>

        {{-- Daftar peran baru --}}
        <form method="POST" action="{{ route('settings.roles.store') }}" class="xl:col-span-2">
            @csrf

            <x-panel title="Daftar peran baru">
                <div class="space-y-5 p-5">
                    <x-select name="journal_id" label="Jurnal" :options="$journals->pluck('name', 'id')->all()" placeholder="Pilih jurnal" />

                    <x-select name="role" label="Peran"
                              :options="['author' => 'Author (penulis)', 'reviewer' => 'Reviewer (penelaah)']"
                              placeholder="Pilih peran" />

                    <div class="rounded-md bg-sand px-4 py-3 text-xs leading-relaxed text-ink/80">
                        <p><strong>Author</strong> langsung aktif bila jurnal membuka pendaftaran mandiri, selain itu menunggu persetujuan.</p>
                        <p class="mt-1"><strong>Reviewer</strong> selalu menunggu persetujuan Admin Jurnal.</p>
                        <p class="mt-1">Peran Editor, Copy Editor, dan Admin ditetapkan oleh admin.</p>
                    </div>
                </div>

                <div class="flex justify-end border-t border-line px-5 py-4">
                    <x-button type="submit" variant="gold">Daftar</x-button>
                </div>
            </x-panel>
        </form>
    </div>
</x-layouts.app>