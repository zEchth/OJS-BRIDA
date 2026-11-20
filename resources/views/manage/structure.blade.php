{{-- manage/structure.blade.php --}}
@php
    $field = 'block w-full rounded-md border border-control bg-white px-3 py-2 text-sm text-ink shadow-xs transition duration-200 hover:border-ink/60 focus:border-gold focus:outline-none focus:ring-4 focus:ring-gold/20';
    $label = 'mb-1.5 block text-sm font-semibold text-ink';
@endphp
<x-layouts.app title="Seksi & Jenis Naskah" heading="Seksi & Jenis Naskah">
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
                            'editors'     => array_map('strval', $wasEdited ? (array) old('editors', []) : $section->editors->pluck('id')->all()),
                        ];
                    @endphp
                    <tr x-data="{ editOpen: {{ $wasEdited ? 'true' : 'false' }}, name: @js($initial['name']), description: @js($initial['description']), active: @js($initial['active']), editors: @js($initial['editors']) }" x-on:keydown.escape.window="editOpen = false">
                        <td class="max-w-sm px-5 py-4">
                            <button type="button" x-on:click="editOpen = true" class="text-left font-semibold text-ink transition hover:text-gold-dark focus:outline-none focus-visible:underline">{{ $section->name }}</button>
                            @if ($section->description)
                                <p class="mt-0.5 text-xs text-ink-soft">{{ str($section->description)->limit(90) }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex flex-wrap gap-1.5">
                                @forelse ($section->editors as $editor)
                                    <x-badge tone="neutral">{{ $editor->name }}</x-badge>
                                @empty
                                    <x-badge tone="warn">Belum ada</x-badge>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-5 py-4 text-right font-semibold tabular-nums">{{ $sectionUsage->get($section->id, 0) }}</td>
                        <td class="px-5 py-4">
                            @if ($section->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex justify-end gap-2">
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
                                    <input type="hidden" name="sync_editors" value="1">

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

                                    <div class="text-left" x-data="{ options: @js(collect($editorOptions($section))->map(fn ($name, $id) => ['id' => (string) $id, 'name' => $name])->values()->all()), pick: '',
                                                   nameOf(id) { return this.options.find(option => option.id === String(id))?.name ?? ('Pengguna #' + id) } }">
                                        <label for="section-editor-pick-{{ $section->id }}" class="{{ $label }}">Section Editor</label>
                                        <template x-if="options.length === 0">
                                            <p class="text-sm text-ink-soft">Belum ada Section Editor di jurnal ini. Tambahkan lewat menu <a href="{{ route('journal.manage.members.index', $journal) }}" class="font-semibold text-gold-dark underline-offset-2 hover:underline">Pengguna &amp; Peran</a>.</p>
                                        </template>
                                        <div class="relative" x-show="options.length > 0">
                                            <select id="section-editor-pick-{{ $section->id }}" x-model="pick"
                                                    x-on:change="if (pick && ! editors.includes(pick)) { editors.push(pick); } pick = ''"
                                                    class="{{ $field }} cursor-pointer appearance-none pr-9">
                                                <option value="">Pilih Section Editor untuk ditambahkan</option>
                                                <template x-for="option in options" :key="option.id">
                                                    <option :value="option.id" x-text="option.name" x-show="! editors.includes(option.id)" :disabled="editors.includes(option.id)"></option>
                                                </template>
                                            </select>
                                            <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                        </div>

                                        <div class="mt-2 flex flex-wrap gap-1.5" aria-live="polite">
                                            <template x-for="id in editors" :key="id">
                                                <span class="inline-flex items-center gap-1 rounded-md bg-gold-soft py-1 pl-2.5 pr-1 text-sm font-medium text-gold-dark">
                                                    <span x-text="nameOf(id)"></span>
                                                    <button type="button" class="rounded p-0.5 text-gold-dark/70 transition hover:bg-gold/20 hover:text-gold-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60"
                                                            x-on:click="editors = editors.filter(e => e !== id)" x-bind:aria-label="'Lepas ' + nameOf(id)">
                                                        <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                                                    </button>
                                                    <input type="hidden" name="editors[]" x-bind:value="id">
                                                </span>
                                            </template>
                                            <p class="text-xs text-muted" x-show="editors.length === 0">Belum ada Section Editor dipilih.</p>
                                        </div>
                                        @if ($wasEdited) @error('editors') <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p> @enderror @endif
                                    </div>

                                    <div class="text-left">
                                        <x-toggle name="is_active" value="1" x-model="active" label="Seksi aktif" description="Seksi nonaktif tidak bisa dipilih author, naskah lama tetap aman." />
                                    </div>
                                </x-form-modal>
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
