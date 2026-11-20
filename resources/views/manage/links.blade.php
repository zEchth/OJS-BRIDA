{{-- manage/links.blade.php
     Atur Jurnal > Sidebar: logo bertautan "Diindeks oleh" dan "Tools" di sidebar publik jurnal.
     Tambah dan ubah lewat panel samping; urutan per kelompok lewat tombol naik/turun. --}}
<x-layouts.app title="Sidebar" heading="Atur Jurnal">
    @php
        $iconBtn = 'inline-flex h-8 w-8 pointer-coarse:h-11 pointer-coarse:w-11 items-center justify-center rounded-md border border-line-strong bg-white text-ink-soft transition hover:bg-sand hover:text-ink disabled:opacity-40';
        $hints   = [
            \App\Models\JournalLink::GROUP_INDEXING => 'Layanan yang mengindeks jurnal ini, mis. Google Scholar, Garuda, SINTA, Crossref, DOAJ.',
            \App\Models\JournalLink::GROUP_TOOLS    => 'Alat bantu untuk penulis, mis. Mendeley, Zotero, Turnitin, Grammarly.',
        ];

        $blank   = ['group' => \App\Models\JournalLink::GROUP_INDEXING, 'name' => '', 'url' => '', 'is_active' => true, 'image_url' => null];
        $linkMap = $links->flatten()->mapWithKeys(fn ($link) => [(string) $link->id => [
            'group'      => $link->group,
            'name'       => $link->name,
            'url'        => $link->url,
            'is_active'  => (bool) $link->is_active,
            'image_url'  => $link->imageUrl(),
            'update_url' => route('journal.manage.links.update', [$journal, $link]),
        ]])->all();
        $linkMap['new'] = $blank + ['update_url' => route('journal.manage.links.store', $journal)];

        $oldEditing = old('_editing_link') ?: null;
        $oldForm    = $oldEditing ? [
            'group'     => (string) old('group'),
            'name'      => (string) old('name'),
            'url'       => (string) old('url'),
            'is_active' => (bool) old('is_active'),
            'image_url' => $linkMap[$oldEditing]['image_url'] ?? null,
        ] : $blank;
    @endphp

    <x-content-tabs :journal="$journal" active="links" />

    <div class="space-y-6" x-data="{
            editing: @js($oldEditing),
            form: @js($oldForm),
            links: @js($linkMap),
            edit(id, group = null) { this.form = { ...this.links[id], group: group ?? this.links[id].group }; this.editing = id; },
         }">
        @foreach ($groups as $group => $title)
            @php $items = $links->get($group, collect()); @endphp
            <x-panel :title="$title" :subtitle="$hints[$group]">
                <x-slot:actions>
                    <x-button type="button" variant="gold" size="sm" x-on:click="edit('new', '{{ $group }}')">
                        <x-icon name="plus" class="h-4 w-4" /> Tambah
                    </x-button>
                </x-slot:actions>

                @if ($items->isEmpty())
                    <p class="p-5 text-sm text-muted">Belum ada tautan. Kelompok ini tidak tampil di sidebar sampai ada tautan aktif.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($items as $link)
                            <li class="flex flex-wrap items-center gap-3 px-5 py-3">
                                <span class="flex h-12 w-28 shrink-0 items-center justify-center rounded-md border border-line-strong bg-white p-1.5">
                                    @if ($link->imageUrl())
                                        <img src="{{ $link->imageUrl() }}" alt="" class="max-h-full max-w-full object-contain">
                                    @else
                                        <span class="text-2xs font-semibold text-muted">Tanpa logo</span>
                                    @endif
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="flex items-center gap-2 truncate text-sm font-semibold text-ink">
                                        {{ $link->name }}
                                        @unless ($link->is_active) <x-badge tone="neutral">Nonaktif</x-badge> @endunless
                                    </p>
                                    <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer" class="truncate text-xs text-info hover:underline">{{ $link->host() }}</a>
                                </div>
                                <form method="POST" action="{{ route('journal.manage.links.move', [$journal, $link]) }}" class="flex gap-1">
                                    @csrf
                                    <button name="direction" value="up" class="{{ $iconBtn }}" title="Naikkan" aria-label="Naikkan {{ $link->name }}" @disabled($loop->first)>↑</button>
                                    <button name="direction" value="down" class="{{ $iconBtn }}" title="Turunkan" aria-label="Turunkan {{ $link->name }}" @disabled($loop->last)>↓</button>
                                </form>
                                <button type="button" x-on:click="edit('{{ $link->id }}')" class="{{ $iconBtn }}" title="Ubah" aria-label="Ubah {{ $link->name }}"><x-icon name="pen-line" class="h-4 w-4" /></button>
                                <form method="POST" action="{{ route('journal.manage.links.destroy', [$journal, $link]) }}"
                                      data-confirm="Hapus tautan {{ $link->name }}? Logonya ikut dihapus dari penyimpanan.">
                                    @csrf @method('DELETE')
                                    <button class="{{ $iconBtn }} text-bad! hover:bg-bad-soft!" title="Hapus" aria-label="Hapus {{ $link->name }}"><x-icon name="trash" class="h-4 w-4" /></button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        @endforeach

        @if ($journal->isActive())
            <p class="text-sm"><a href="{{ route('journal.home', $journal) }}" target="_blank" rel="noopener" class="font-semibold text-gold hover:text-gold-dark">Lihat sidebar di halaman publik →</a></p>
        @endif

        <x-side-panel model="editing !== null" close="editing = null" enctype="multipart/form-data" action-bind="links[editing]?.update_url"
                      title-bind="editing === 'new' ? 'Tautan baru' : 'Ubah tautan'" submit="Simpan tautan" width="max-w-xl">
            <input type="hidden" name="_editing_link" x-bind:value="editing">
            <input type="hidden" name="_method" value="PUT" x-bind:disabled="editing === 'new'">

            <x-select size="compact" name="group" label="Kelompok" :options="$groups" x-model="form.group" required />
            <x-input size="compact" name="name" label="Nama" x-model="form.name" placeholder="Contoh: Google Scholar" required
                     hint="Dibacakan pembaca layar dan tampil sebagai tombol bila logo tidak diunggah." />
            <x-input size="compact" name="url" type="url" label="Tautan" x-model="form.url" placeholder="https://" required
                     hint="Alamat lengkap diawali https://, mis. profil jurnal di Google Scholar. Dibuka di tab baru." />

            <x-file-upload :max-size="\App\Models\JournalLink::MAX_IMAGE_KB * 1024" name="image" label="Logo" accept=".jpg,.jpeg,.png,.webp"
                           hint="JPG, PNG, atau WEBP, maksimal 1 MB. Disarankan mendatar, sekitar 300 × 100 piksel, berlatar putih atau transparan."
                           existing-bind="form.image_url ? { name: 'Logo ' + (form.name || 'tautan'), url: form.image_url, thumb: form.image_url } : null" remove-name="remove_image" reset-on="editing" />

            <x-toggle name="is_active" value="1" x-model="form.is_active" label="Tampilkan di sidebar" />
        </x-side-panel>
    </div>
</x-layouts.app>
