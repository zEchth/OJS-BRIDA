{{-- manage/structure.blade.php -- Pengiriman Naskah > Seksi & Jenis Naskah. Section Editor tiap seksi diatur lewat tombol
     ikon anggota yang membuka panel samping (manage/partials/section-editors-panel); panelnya langsung terbuka untuk
     seksi yang baru ditambahkan. Modal ubah hanya nama, deskripsi, dan status. --}}
@php
    $field = 'block w-full rounded-md border border-control bg-white px-3 py-2 text-sm text-ink shadow-xs transition duration-200 hover:border-ink/60 focus:border-gold focus:outline-none focus:ring-4 focus:ring-gold/20';
    $label = 'mb-1.5 block text-sm font-semibold text-ink';
@endphp
<x-layouts.app title="Seksi & Jenis Naskah" heading="Pengiriman Naskah">
    <x-content-tabs :journal="$journal" active="structure" />

    {{-- Seksi --}}
    <x-panel title="Seksi" x-data="{ addOpen: {{ $errors->hasAny(['section_name', 'section_description']) ? 'true' : 'false' }} }" x-on:keydown.escape.window="addOpen = false">
        <x-slot:actions>
            <x-button type="button" variant="gold" x-on:click="addOpen = true">Tambah seksi</x-button>
        </x-slot:actions>

        @if ($sections->isEmpty())
            <div class="p-5">
                <x-empty-state title="Belum ada seksi">
                    Tambahkan minimal satu seksi agar author bisa mengirim naskah.
                </x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">Seksi</th>
                        <th scope="col" class="px-5 py-3">Section Editor</th>
                        <th scope="col" class="px-5 py-3 text-right">Naskah</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($sections as $section)
                    @php
                        $wasEdited = (string) old('edit_section_id') === (string) $section->id;
                        $initial   = [
                            'name'        => $wasEdited ? old('name') : $section->name,
                            'description' => $wasEdited ? old('description') : $section->description,
                            'active'      => $wasEdited ? (bool) old('is_active') : (bool) $section->is_active,
                        ];
                        $openMembers = (int) session('members_panel', old('members_panel')) === $section->id;
                    @endphp
                    <tr x-data="{ editOpen: {{ $wasEdited ? 'true' : 'false' }}, membersOpen: {{ $openMembers ? 'true' : 'false' }}, name: @js($initial['name']), description: @js($initial['description']), active: @js($initial['active']) }" x-on:keydown.escape.window="editOpen = false">
                        <td class="max-w-sm px-5 py-4">
                            <button type="button" x-on:click="editOpen = true" class="text-left font-semibold text-ink transition hover:text-gold-dark focus:outline-none focus-visible:underline">{{ $section->name }}</button>
                            @if ($section->description)
                                <p class="mt-0.5 text-xs text-ink-soft">{{ str($section->description)->limit(90) }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            @if ($section->editors->isEmpty())
                                <x-badge tone="warn">Belum ada</x-badge>
                            @else
                                <p class="max-w-xs text-ink-soft">{{ $section->editors->sortBy('name')->pluck('name')->join(', ') }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right font-semibold tabular-nums">{{ $sectionUsage->get($section->id, 0) }}</td>
                        <td class="px-5 py-4">
                            @if ($section->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex justify-end gap-2">
                                <x-button type="button" variant="outline" size="icon" x-on:click="membersOpen = true" title="Section Editor seksi ini" aria-label="Section Editor seksi {{ $section->name }}">
                                    <x-icon name="users" class="h-4 w-4" />
                                </x-button>
                                <x-button type="button" variant="outline" size="icon" x-on:click="editOpen = true" title="Ubah seksi" aria-label="Ubah seksi {{ $section->name }}">
                                    <x-icon name="pen-line" class="h-4 w-4" />
                                </x-button>
                                <form method="POST" action="{{ route('journal.manage.sections.destroy', [$journal, $section]) }}" data-confirm="Hapus seksi &quot;{{ $section->name }}&quot; secara permanen? Hanya bisa dihapus bila belum ada naskah yang memakainya.">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="outline" size="icon" title="Hapus seksi" aria-label="Hapus seksi {{ $section->name }}">
                                        <x-icon name="trash" class="h-4 w-4 text-bad" />
                                    </x-button>
                                </form>

                                <x-form-modal model="editOpen" title="Ubah seksi" method="PUT" :action="route('journal.manage.sections.update', [$journal, $section])" submit="Simpan perubahan">
                                    <input type="hidden" name="edit_section_id" value="{{ $section->id }}">

                                    <div class="text-left">
                                        <label for="section-name-{{ $section->id }}" class="{{ $label }}">Nama seksi <span class="text-bad">*</span></label>
                                        <input id="section-name-{{ $section->id }}" name="name" x-model="name" required maxlength="100" class="{{ $field }} {{ $wasEdited && $errors->has('name') ? 'border-bad' : '' }}">
                                        @if ($wasEdited) @error('name') <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p> @enderror @endif
                                    </div>

                                    <div class="text-left">
                                        <label for="section-desc-{{ $section->id }}" class="{{ $label }}">Deskripsi</label>
                                        <textarea id="section-desc-{{ $section->id }}" name="description" x-model="description" rows="3" maxlength="1000" x-data="{ fit() { const el = this.$el; if (! el.offsetWidth) return; el.style.height = 'auto'; el.style.height = (el.scrollHeight + el.offsetHeight - el.clientHeight) + 'px'; el.style.overflowY = el.scrollHeight > el.clientHeight + 1 ? 'auto' : 'hidden'; } }" x-init="fit(); new ResizeObserver(() => { if ($el.offsetWidth !== $el._w) { $el._w = $el.offsetWidth; fit(); } }).observe($el)" x-on:input.passive="fit()" class="{{ $field }} resize-none overflow-hidden max-h-96"></textarea>
                                        @if ($wasEdited) @error('description') <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p> @enderror @endif
                                    </div>

                                    <div class="text-left">
                                        <x-toggle name="is_active" value="1" x-model="active" label="Seksi aktif" description="Seksi nonaktif tidak bisa dipilih author, naskah lama tetap aman." />
                                    </div>
                                </x-form-modal>

                                @include('manage.partials.section-editors-panel')
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif

        <x-form-modal model="addOpen" title="Tambah seksi" :action="route('journal.manage.sections.store', $journal)" submit="Simpan">
            <x-input size="compact" name="section_name" label="Nama seksi" required />
            <x-input size="compact" name="section_description" label="Deskripsi (opsional)" />
        </x-form-modal>
    </x-panel>

    {{-- Jenis naskah --}}
    <x-panel class="mt-stack" title="Jenis naskah" x-data="{ addOpen: {{ $errors->hasAny(['type_name', 'type_description']) ? 'true' : 'false' }} }" x-on:keydown.escape.window="addOpen = false">
        <x-slot:actions>
            <x-button type="button" variant="gold" x-on:click="addOpen = true">Tambah jenis</x-button>
        </x-slot:actions>

        @if ($types->isEmpty())
            <div class="p-5">
                <x-empty-state title="Belum ada jenis naskah">
                    Tambahkan jenis naskah, misalnya Artikel Riset atau Studi Kasus, agar author bisa memilihnya saat mengirim naskah.
                </x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">Jenis naskah</th>
                        <th scope="col" class="px-5 py-3 text-right">Naskah</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($types as $type)
                    @php
                        $wasEdited = (string) old('edit_type_id') === (string) $type->id;
                        $initial   = [
                            'name'        => $wasEdited ? old('name') : $type->name,
                            'description' => $wasEdited ? old('description') : $type->description,
                            'active'      => $wasEdited ? (bool) old('is_active') : (bool) $type->is_active,
                        ];
                    @endphp
                    <tr x-data="{ editOpen: {{ $wasEdited ? 'true' : 'false' }}, name: @js($initial['name']), description: @js($initial['description']), active: @js($initial['active']) }" x-on:keydown.escape.window="editOpen = false">
                        <td class="max-w-sm px-5 py-4">
                            <button type="button" x-on:click="editOpen = true" class="text-left font-semibold text-ink transition hover:text-gold-dark focus:outline-none focus-visible:underline">{{ $type->name }}</button>
                            @if ($type->description)
                                <p class="mt-0.5 text-xs text-ink-soft">{{ str($type->description)->limit(90) }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right font-semibold tabular-nums">{{ $typeUsage->get($type->id, 0) }}</td>
                        <td class="px-5 py-4">
                            @if ($type->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex justify-end gap-2">
                                <x-button type="button" variant="outline" size="icon" x-on:click="editOpen = true" title="Ubah jenis naskah" aria-label="Ubah jenis naskah {{ $type->name }}">
                                    <x-icon name="pen-line" class="h-4 w-4" />
                                </x-button>
                                <form method="POST" action="{{ route('journal.manage.types.destroy', [$journal, $type]) }}" data-confirm="Hapus jenis naskah &quot;{{ $type->name }}&quot; secara permanen? Hanya bisa dihapus bila belum ada naskah yang memakainya.">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="outline" size="icon" title="Hapus jenis naskah" aria-label="Hapus jenis naskah {{ $type->name }}">
                                        <x-icon name="trash" class="h-4 w-4 text-bad" />
                                    </x-button>
                                </form>

                                <x-form-modal model="editOpen" title="Ubah jenis naskah" method="PUT" :action="route('journal.manage.types.update', [$journal, $type])" submit="Simpan perubahan">
                                    <input type="hidden" name="edit_type_id" value="{{ $type->id }}">

                                    <div class="text-left">
                                        <label for="type-name-{{ $type->id }}" class="{{ $label }}">Nama jenis naskah <span class="text-bad">*</span></label>
                                        <input id="type-name-{{ $type->id }}" name="name" x-model="name" required maxlength="100" class="{{ $field }} {{ $wasEdited && $errors->has('name') ? 'border-bad' : '' }}">
                                        @if ($wasEdited) @error('name') <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p> @enderror @endif
                                    </div>

                                    <div class="text-left">
                                        <label for="type-desc-{{ $type->id }}" class="{{ $label }}">Deskripsi</label>
                                        <textarea id="type-desc-{{ $type->id }}" name="description" x-model="description" rows="3" maxlength="1000" x-data="{ fit() { const el = this.$el; if (! el.offsetWidth) return; el.style.height = 'auto'; el.style.height = (el.scrollHeight + el.offsetHeight - el.clientHeight) + 'px'; el.style.overflowY = el.scrollHeight > el.clientHeight + 1 ? 'auto' : 'hidden'; } }" x-init="fit(); new ResizeObserver(() => { if ($el.offsetWidth !== $el._w) { $el._w = $el.offsetWidth; fit(); } }).observe($el)" x-on:input.passive="fit()" class="{{ $field }} resize-none overflow-hidden max-h-96"></textarea>
                                        @if ($wasEdited) @error('description') <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p> @enderror @endif
                                    </div>

                                    <div class="text-left">
                                        <x-toggle name="is_active" value="1" x-model="active" label="Jenis naskah aktif" description="Yang nonaktif tidak bisa dipilih author, naskah lama tetap aman." />
                                    </div>
                                </x-form-modal>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif

        <x-form-modal model="addOpen" title="Tambah jenis naskah" :action="route('journal.manage.types.store', $journal)" submit="Simpan">
            <x-input size="compact" name="type_name" label="Nama jenis naskah" placeholder="Contoh: Artikel Riset" required />
            <x-input size="compact" name="type_description" label="Deskripsi (opsional)" />
        </x-form-modal>
    </x-panel>
</x-layouts.app>
