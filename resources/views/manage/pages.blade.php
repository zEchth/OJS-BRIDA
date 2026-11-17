<x-layouts.app title="Halaman" heading="Atur Jurnal">
    @php
        $iconBtn = 'inline-flex h-9 w-9 pointer-coarse:h-11 pointer-coarse:w-11 items-center justify-center rounded-md border border-line-strong bg-white text-ink/70 transition hover:bg-sand hover:text-ink';
    @endphp

    <x-content-tabs :journal="$journal" active="pages" />

    <div x-data="{ addOpen: {{ $errors->hasAny(['title', 'slug']) ? 'true' : 'false' }} }" x-on:keydown.escape.window="addOpen = false">
    <x-panel title="Halaman Quick Menu" subtitle="Isi dari halaman seperti Author Guidelines dan Editorial Board. Hanya halaman aktif yang tampil di situs publik.">
        <x-slot:actions>
            <x-button type="button" variant="gold" size="sm" x-on:click="addOpen = true">
                <x-icon name="plus" class="h-4 w-4" /> Tambah halaman
            </x-button>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[0.6875rem] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th scope="col" class="px-5 py-3">Halaman</th>
                        <th scope="col" class="px-5 py-3">Konten</th>
                        <th scope="col" class="px-5 py-3 text-right">Urutan</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($pages as $page)
                        <tr class="hover:bg-cream/60">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $page->title }}</p>
                                <p class="text-xs text-muted">/j/{{ $journal->slug }}/p/{{ $page->slug }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if (filled($page->content)) <x-badge tone="ok">Terisi</x-badge> @else <x-badge tone="warn">Kosong</x-badge> @endif
                            </td>
                            <td class="px-5 py-4 text-right text-ink/80">{{ $page->sort_order }}</td>
                            <td class="px-5 py-4">
                                @if ($page->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('journal.manage.pages.edit', [$journal, $page]) }}" class="{{ $iconBtn }}" title="Ubah halaman" aria-label="Ubah halaman">
                                        <x-icon name="pen-line" class="h-4 w-4" />
                                    </a>
                                    @if ($journal->isActive() && $page->is_active)
                                        <a href="{{ route('journal.page', [$journal, $page->slug]) }}" target="_blank" rel="noopener"
                                           class="{{ $iconBtn }}" title="Lihat halaman publik" aria-label="Lihat halaman publik">
                                            <x-icon name="external-link" class="h-4 w-4" />
                                        </a>
                                    @endif
                                    <form method="POST" action="{{ route('journal.manage.pages.destroy', [$journal, $page]) }}"
                                          data-confirm="Hapus halaman {{ $page->title }} secara permanen?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="{{ $iconBtn }} text-bad! hover:bg-bad-soft!" title="Hapus halaman" aria-label="Hapus halaman {{ $page->title }}">
                                            <x-icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-muted">
                                Belum ada halaman. Klik <strong>Buat halaman standar</strong> untuk membuat 7 halaman Quick Menu, atau tambahkan halaman kustom lewat tombol <strong>Tambah halaman</strong>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($missingStandard)
            <div class="flex justify-end border-t border-line px-5 py-4">
                <form method="POST" action="{{ route('journal.manage.pages.defaults', $journal) }}"
                      data-confirm="Buat halaman standar yang belum ada? Halaman baru dibuat nonaktif dan halaman yang sudah ada tidak diubah."
                      data-confirm-title="Buat halaman standar" data-confirm-ok="Ya, buat" data-confirm-tone="gold">
                    @csrf
                    <x-button type="submit" variant="gold" size="sm">Buat halaman standar</x-button>
                </form>
            </div>
        @endif
    </x-panel>

    <x-form-modal model="addOpen" title="Tambah halaman" :action="route('journal.manage.pages.store', $journal)" submit="Tambah halaman">
        <x-input size="compact" name="title" label="Judul halaman kustom" placeholder="Contoh: Kebijakan Privasi" />
        <x-input size="compact" name="slug" label="Alamat halaman" placeholder="Opsional" hint="Dibuat otomatis dari judul bila kosong." />
    </x-form-modal>
    </div>
</x-layouts.app>