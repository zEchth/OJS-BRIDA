<x-layouts.app title="Pengumuman" heading="Atur Jurnal">
    @php
        $toLocal = fn ($moment) => $moment?->copy()->setTimezone(\App\Support\Wita::TIMEZONE)->format('Y-m-d\TH:i');
        $blank   = ['title' => '', 'status' => 'draft', 'is_pinned' => false, 'published_at' => '', 'expires_at' => '', 'has_cover' => false];
        $map     = $announcements->mapWithKeys(fn ($a) => [(string) $a->id => [
            'title'        => $a->title,
            'status'       => $a->is_published ? 'published' : 'draft',
            'is_pinned'    => (bool) $a->is_pinned,
            'published_at' => $toLocal($a->published_at) ?? '',
            'expires_at'   => $toLocal($a->expires_at) ?? '',
            'has_cover'    => filled($a->cover_image),
            'update_url'   => route('journal.manage.announcements.update', [$journal, $a]),
        ]])->all();
        $map['new']      = $blank + ['update_url' => route('journal.manage.announcements.store', $journal)];
        $initialEditing  = old('_editing') ?: null;
        $initialForm     = $initialEditing
            ? ['title' => (string) old('title'), 'status' => old('status', 'draft'), 'is_pinned' => (bool) old('is_pinned'), 'published_at' => (string) old('published_at'), 'expires_at' => (string) old('expires_at'), 'has_cover' => $map[$initialEditing]['has_cover'] ?? false]
            : $blank;
        $iconBtn = 'inline-flex h-9 w-9 pointer-coarse:h-11 pointer-coarse:w-11 items-center justify-center rounded-md border border-line-strong bg-white text-ink/70 transition hover:bg-sand hover:text-ink';
        $statuses = [
            'draft'     => ['Draf', 'neutral'],
            'scheduled' => ['Terjadwal', 'info'],
            'published' => ['Terbit', 'ok'],
            'expired'   => ['Kedaluwarsa', 'warn'],
        ];
    @endphp

    <x-content-tabs :journal="$journal" active="announcements" />

    <div x-data="{
            editing: @js($initialEditing),
            items: @js($map),
            form: @js($initialForm),
            edit(id) { this.form = { ...this.items[id] }; this.editing = id; },
         }">
    <x-panel title="Pengumuman" subtitle="Tampil di menu Announcements. Hanya yang terbit, waktunya sudah tiba, dan belum kedaluwarsa yang terlihat publik.">
        <x-slot:actions>
            <x-button type="button" variant="gold" size="sm" x-on:click="edit('new')">+ Pengumuman</x-button>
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
                                    <button type="button" x-on:click="edit('{{ $announcement->id }}')" class="{{ $iconBtn }}" title="Ubah pengumuman" aria-label="Ubah pengumuman {{ $announcement->title }}"><x-icon name="pen-line" class="h-4 w-4" /></button>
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

    <x-side-panel model="editing !== null" close="editing = null" enctype="multipart/form-data" action-bind="items[editing]?.update_url"
                  title-bind="editing === 'new' ? 'Pengumuman baru' : 'Ubah pengumuman'" submit="Simpan pengumuman">
        <input type="hidden" name="_editing" x-bind:value="editing">
        <input type="hidden" name="_method" value="PUT" x-bind:disabled="editing === 'new'">

        <x-input size="compact" name="title" label="Judul" x-model="form.title" required />

        @foreach ($announcements as $announcement)
            <template x-if="editing === '{{ $announcement->id }}'">
                <x-rich-editor name="content" label="Isi pengumuman" :value="$announcement->content" :standalone="old('_editing') !== (string) $announcement->id"
                               :upload-url="route('journal.manage.pages.image', $journal)" />
            </template>
        @endforeach
        <template x-if="editing === 'new'">
            <x-rich-editor name="content" label="Isi pengumuman" value="" :standalone="old('_editing') !== 'new'"
                           :upload-url="route('journal.manage.pages.image', $journal)" />
        </template>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-select size="compact" name="status" label="Status" :options="['draft' => 'Draf (tidak tampil)', 'published' => 'Terbit']" x-model="form.status" required />
            <div class="sm:pt-[27px]">
                <x-toggle name="is_pinned" value="1" x-model="form.is_pinned" label="Sematkan di paling atas" />
            </div>
            <x-input size="compact" name="published_at" type="datetime-local" label="Tanggal terbit (WITA)" x-model="form.published_at"
                     hint="Kosongkan untuk terbit sekarang. Isi tanggal mendatang untuk menjadwalkan." />
            <x-input size="compact" name="expires_at" type="datetime-local" label="Kedaluwarsa (WITA, opsional)" x-model="form.expires_at"
                     hint="Setelah waktu ini pengumuman tidak tampil lagi." />
        </div>

        <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
            <p x-show="form.has_cover" x-cloak class="shrink-0 rounded-md bg-sand px-3 py-2 text-xs text-ink/80">Sampul terpasang</p>
            <div class="min-w-0 flex-1 space-y-3">
                <x-file-upload :max-size="5 * 1024 * 1024" name="cover" label="Gambar sampul (opsional)" accept=".jpg,.jpeg,.png,.webp" hint="JPG, PNG, atau WEBP, maksimal 5 MB." />
                <div x-show="form.has_cover" x-cloak>
                    <x-toggle name="remove_cover" value="1" label="Hapus sampul saat ini" />
                </div>
            </div>
        </div>
    </x-side-panel>
    </div>
</x-layouts.app>
