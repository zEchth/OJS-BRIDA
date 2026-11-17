<x-layouts.app title="Pengumuman" heading="Atur Jurnal">
    @php
        $iconBtn = 'inline-flex h-9 w-9 pointer-coarse:h-11 pointer-coarse:w-11 items-center justify-center rounded-md border border-line-strong bg-white text-ink/70 transition hover:bg-sand hover:text-ink';
        $statuses = [
            'draft'     => ['Draf', 'neutral'],
            'scheduled' => ['Terjadwal', 'info'],
            'published' => ['Terbit', 'ok'],
            'expired'   => ['Kedaluwarsa', 'warn'],
        ];
    @endphp

    <x-content-tabs :journal="$journal" active="announcements" />

    <x-panel title="Pengumuman" subtitle="Tampil di menu Announcements. Hanya yang terbit, waktunya sudah tiba, dan belum kedaluwarsa yang terlihat publik.">
        <x-slot:actions>
            <x-button variant="gold" size="sm" :href="route('journal.manage.announcements.create', $journal)">+ Pengumuman</x-button>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[0.6875rem] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th scope="col" class="px-5 py-3">Judul</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3">Terbit</th>
                        <th scope="col" class="px-5 py-3">Kedaluwarsa</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($announcements as $announcement)
                        @php [$label, $tone] = $statuses[$announcement->status()]; @endphp
                        <tr class="hover:bg-cream/60">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">
                                    {{ $announcement->title }}
                                    @if ($announcement->is_pinned) <x-badge tone="gold">Tersemat</x-badge> @endif
                                </p>
                                <p class="text-xs text-muted">/j/{{ $journal->slug }}/pengumuman/{{ $announcement->slug }}</p>
                            </td>
                            <td class="px-5 py-4"><x-badge :tone="$tone">{{ $label }}</x-badge></td>
                            <td class="px-5 py-4 text-ink/80">{{ \App\Support\Wita::format($announcement->published_at) ?? '—' }}</td>
                            <td class="px-5 py-4 text-ink/80">{{ \App\Support\Wita::format($announcement->expires_at) ?? '—' }}</td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('journal.manage.announcements.edit', [$journal, $announcement]) }}" class="{{ $iconBtn }}" title="Ubah pengumuman" aria-label="Ubah pengumuman"><x-icon name="pen-line" class="h-4 w-4" /></a>
                                    @if ($journal->isActive() && $announcement->isVisible())
                                        <a href="{{ route('journal.announcements.show', [$journal, $announcement]) }}" target="_blank" rel="noopener" class="{{ $iconBtn }}" title="Lihat halaman publik" aria-label="Lihat halaman publik"><x-icon name="external-link" class="h-4 w-4" /></a>
                                    @endif
                                    <form method="POST" action="{{ route('journal.manage.announcements.destroy', [$journal, $announcement]) }}"
                                          data-confirm="Hapus pengumuman {{ $announcement->title }} secara permanen?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="{{ $iconBtn }} text-bad! hover:bg-bad-soft!" title="Hapus pengumuman" aria-label="Hapus pengumuman {{ $announcement->title }}">
                                            <x-icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-muted">Belum ada pengumuman. Klik <strong>+ Pengumuman</strong> untuk membuatnya.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-panel>
</x-layouts.app>
