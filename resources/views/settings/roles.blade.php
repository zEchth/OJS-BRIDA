{{-- settings/roles.blade.php --}}

<x-layouts.app title="Pengaturan" heading="Pengaturan">
    <x-settings-tabs active="roles" />

    <div class="grid items-start gap-6 xl:grid-cols-5">
        {{-- Daftar peran saya --}}
        <x-panel class="xl:col-span-3" title="Peran saya" subtitle="Peran yang aktif dapat dipilih lewat kartu pengguna di sidebar.">
            @if (count($mine) === 0)
                <div class="p-5">
                    <x-empty-state title="Anda belum memiliki peran" icon="users">
                        Daftarkan diri sebagai Author atau Reviewer di jurnal pilihan Anda lewat formulir di samping.
                    </x-empty-state>
                </div>
            @else
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th scope="col" class="px-5 py-3">Peran</th>
                            <th scope="col" class="px-5 py-3">Jurnal</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3">Sejak</th>
                        </tr>
                    </x-slot:head>

                    @foreach ($mine as $row)
                        @php
                            $statusMap = [
                                'active'   => ['Aktif', 'ok'],
                                'pending'  => ['Menunggu persetujuan', 'warn'],
                                'inactive' => ['Nonaktif', 'neutral'],
                            ];
                            [$statusLabel, $statusTone] = $statusMap[$row->status] ?? [$row->status, 'neutral'];
                        @endphp
                        <tr>
                            <td class="px-5 py-4 font-semibold text-ink">{{ $row->role->name }}</td>
                            <td class="px-5 py-4 text-ink/80">{{ $row->journal?->name ?? 'Seluruh sistem' }}</td>
                            <td class="px-5 py-4"><x-badge :tone="$statusTone" :dot="true">{{ $statusLabel }}</x-badge></td>
                            <td class="whitespace-nowrap px-5 py-4 tabular-nums text-ink/80">{{ \App\Support\Wita::date($row->assigned_at, 'd M Y') }}</td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-panel>

        {{-- Daftar peran baru --}}
        <form method="POST" action="{{ route('settings.roles.store') }}" class="xl:col-span-2"
              x-data="{ journal: @js((string) old('journal_id')), role: @js((string) old('role')) }">
            @csrf

            <x-panel title="Daftar peran baru" subtitle="Pilih jurnal, lalu peran yang Anda inginkan.">
                <div class="space-y-5 p-5">
                    <x-select name="journal_id" label="Jurnal" :options="$journals->pluck('name', 'id')->all()" placeholder="Pilih jurnal" x-model="journal" />

                    <fieldset>
                        <legend class="text-sm font-semibold text-ink">Peran</legend>
                        <div class="mt-2 grid gap-3">
                            <x-radio-card name="role" value="author" label="Author (penulis)"
                                          description="Langsung aktif bila jurnal membuka pendaftaran mandiri, selain itu menunggu persetujuan."
                                          :checked="old('role') === 'author'" x-model="role" />
                            <x-radio-card name="role" value="reviewer" label="Reviewer (penelaah)"
                                          description="Selalu menunggu persetujuan Admin Jurnal."
                                          :checked="old('role') === 'reviewer'" x-model="role" />
                        </div>

                        @error('role')
                            <p class="mt-2 text-xs font-medium text-bad">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <p class="flex items-start gap-2 text-xs leading-relaxed text-ink/70">
                        <svg class="mt-px h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                        Peran Editor, Copy Editor, dan Admin ditetapkan oleh admin.
                    </p>
                </div>

                <x-slot:footer>
                    <div class="flex justify-end">
                        <x-button type="submit" variant="gold" x-bind:disabled="! journal || ! role">Daftar</x-button>
                    </div>
                </x-slot:footer>
            </x-panel>
        </form>
    </div>
</x-layouts.app>
