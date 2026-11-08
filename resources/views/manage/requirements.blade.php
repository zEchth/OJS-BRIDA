<x-layouts.app title="Persyaratan Pengiriman" heading="Atur Jurnal">
    @php
        $iconBtn = 'inline-flex h-9 w-9 pointer-coarse:h-11 pointer-coarse:w-11 items-center justify-center rounded-md border border-line-strong bg-white text-ink/70 transition hover:bg-sand hover:text-ink disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-white';
    @endphp

    <x-content-tabs :journal="$journal" active="requirements" />

    <x-panel title="Checklist persyaratan pengiriman"
             subtitle="Ditampilkan kepada author pada langkah Persyaratan saat Kirim Naskah. Butir wajib harus dicentang sebelum author bisa melanjutkan.">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[11px] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th scope="col" class="px-5 py-3">Urutan</th>
                        <th scope="col" class="px-5 py-3">Persyaratan</th>
                        <th scope="col" class="px-5 py-3">Sifat</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($items as $item)
                        <tr class="hover:bg-cream/60">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-5 text-center text-xs font-semibold text-muted">{{ $loop->iteration }}</span>
                                    <form method="POST" action="{{ route('journal.manage.requirements.move', [$journal, $item]) }}">
                                        @csrf
                                        <input type="hidden" name="direction" value="up">
                                        <button type="submit" class="{{ $iconBtn }}" @disabled($loop->first) aria-label="Naikkan">↑</button>
                                    </form>
                                    <form method="POST" action="{{ route('journal.manage.requirements.move', [$journal, $item]) }}">
                                        @csrf
                                        <input type="hidden" name="direction" value="down">
                                        <button type="submit" class="{{ $iconBtn }}" @disabled($loop->last) aria-label="Turunkan">↓</button>
                                    </form>
                                </div>
                            </td>
                            <td class="max-w-xl px-5 py-4 text-ink">{{ $item->content }}</td>
                            <td class="px-5 py-4">
                                @if ($item->is_required) <x-badge tone="gold">Wajib</x-badge> @else <x-badge tone="neutral">Opsional</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">
                                @if ($item->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end">
                                    <a href="{{ route('journal.manage.requirements.edit', [$journal, $item]) }}" class="{{ $iconBtn }}" title="Ubah persyaratan" aria-label="Ubah persyaratan">
                                        <x-icon name="pen-line" class="h-4 w-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-muted">Belum ada persyaratan. Tambahkan di bawah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('journal.manage.requirements.store', $journal) }}" class="space-y-4 border-t border-line p-5">
            @csrf
            <x-textarea size="compact" name="content" label="Persyaratan baru" rows="3" />

            <div class="flex flex-wrap items-center justify-between gap-4">
                <label class="flex items-center gap-2 text-sm text-ink">
                    <input type="checkbox" name="is_required" value="1" checked class="h-4 w-4 rounded border-control accent-gold">
                    Wajib dicentang author
                </label>
                <x-button type="submit" variant="gold">Tambah persyaratan</x-button>
            </div>
        </form>
    </x-panel>
</x-layouts.app>