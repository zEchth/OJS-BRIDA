<x-layouts.app title="Halaman" heading="Situs Publik">
    @php
        $pagesMap = $pages->mapWithKeys(fn ($page) => [$page->id => [
            'title'      => $page->title,
            'is_active'  => (bool) $page->is_active,
            'address'    => '/j/'.$journal->slug.'/p/'.$page->slug,
            'update_url' => route('journal.manage.pages.update', [$journal, $page]),
        ]]);
        $initialEditing = (int) (old('_editing') ?: session('edit_page')) ?: null;
        $initialForm    = session()->hasOldInput() && old('_editing')
            ? ['title' => (string) old('title'), 'is_active' => (bool) old('is_active')]
            : ($initialEditing ? ($pagesMap[$initialEditing] ?? null) : null);
        $iconBtn = 'inline-flex h-9 w-9 pointer-coarse:h-11 pointer-coarse:w-11 items-center justify-center rounded-md border border-line-strong bg-white text-ink-soft transition hover:bg-sand hover:text-ink';
    @endphp

    <x-content-tabs :journal="$journal" active="pages" />

    <div x-data="{
            addOpen: {{ $errors->hasAny(['title', 'slug']) && ! old('_editing') ? 'true' : 'false' }},
            editing: @js($initialEditing),
            pages: @js($pagesMap),
            form: @js($initialForm ?? ['title' => '', 'is_active' => false]),
            edit(id) { this.form = { ...this.pages[id] }; this.editing = id; },
         }" x-on:keydown.escape.window="addOpen = false">
    <x-panel title="Halaman Quick Menu">
        <x-slot:actions>
            <x-button type="button" variant="gold" size="sm" x-on:click="addOpen = true">
                <x-icon name="plus" class="h-4 w-4" /> Tambah halaman
            </x-button>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand eyebrow font-bold text-ink-soft">
                    <tr>
                        <th scope="col" class="px-5 py-3">Urutan</th>
                        <th scope="col" class="px-5 py-3">Halaman</th>
                        <th scope="col" class="px-5 py-3">Konten</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line" x-data="reorderList()">
                    @forelse ($pages as $page)
                        <tr class="bg-white hover:bg-cream/60" data-reorder-item data-reorder-title="{{ $page->title }}" data-move-url="{{ route('journal.manage.pages.move', [$journal, $page]) }}">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <x-reorder-handle :label="$page->title" />
                                    <span class="w-5 text-center text-xs font-semibold tabular-nums text-muted" data-reorder-number>{{ $loop->iteration }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $page->title }}</p>
                                <p class="text-xs text-muted">/j/{{ $journal->slug }}/p/{{ $page->slug }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if (filled($page->content)) <x-badge tone="ok">Terisi</x-badge> @else <x-badge tone="warn">Kosong</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">
                                @if ($page->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <button type="button" x-on:click="edit({{ $page->id }})" class="{{ $iconBtn }}" title="Ubah halaman" aria-label="Ubah halaman {{ $page->title }}">
                                        <x-icon name="pen-line" class="h-4 w-4" />
                                    </button>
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

    <x-side-panel model="editing !== null" close="editing = null" action-bind="pages[editing]?.update_url" method="PUT"
                  title-bind="'Ubah halaman: ' + (pages[editing]?.title ?? '')" submit="Simpan halaman">
        <input type="hidden" name="_editing" x-bind:value="editing">

        <x-input size="compact" name="title" label="Judul halaman" x-model="form.title" required />

        <div class="rounded-md bg-sand px-4 py-3 text-xs text-ink-soft">
            Alamat halaman: <strong x-text="pages[editing]?.address"></strong>
            <span class="text-muted">(tidak dapat diubah)</span>
        </div>

        <div>
            <x-toggle name="is_active" value="1" x-model="form.is_active" label="Halaman aktif" description="Tampil di situs publik. Konten tidak boleh kosong. Urutan di Quick Menu diatur dengan menyeret baris di tabel." />
            @error('is_active')
                <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p>
            @enderror
        </div>

        @foreach ($pages as $page)
            <template x-if="editing === {{ $page->id }}">
                <x-rich-editor name="content" label="Konten" :value="$page->content" :standalone="(int) old('_editing') !== $page->id"
                               :upload-url="route('journal.manage.pages.image', $journal)" />
            </template>
        @endforeach
    </x-side-panel>
    </div>
</x-layouts.app>