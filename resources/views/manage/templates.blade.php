<x-layouts.app title="Template Manuskrip" heading="Atur Jurnal">
    @php
        $iconBtn = 'inline-flex h-9 w-9 pointer-coarse:h-11 pointer-coarse:w-11 items-center justify-center rounded-md border border-line-strong bg-white text-ink/70 transition hover:bg-sand hover:text-ink';

        $blankTemplate = ['label' => '', 'type' => '', 'language' => '', 'source' => 'file', 'url' => '', 'active' => true, 'file' => null];
        $templateMap   = $templates->mapWithKeys(fn ($t) => [(string) $t->id => [
            'label'      => $t->label,
            'type'       => (string) $t->manuscript_type_id,
            'language'   => (string) $t->language,
            'source'     => $t->isLink() ? 'link' : 'file',
            'url'        => (string) $t->url,
            'active'     => (bool) $t->is_active,
            'file'       => $t->isLink() ? null : ['name' => $t->file_name, 'url' => route('journal.manage.templates.download', [$journal, $t])],
            'update_url' => route('journal.manage.templates.update', [$journal, $t]),
        ]])->all();
        $templateMap['new'] = $blankTemplate + ['update_url' => route('journal.manage.templates.store', $journal)];

        $oldTemplate = old('_editing_template') ?: null;
        $oldState    = $oldTemplate ? [
            'label'    => (string) old('label'),
            'type'     => (string) old('manuscript_type_id'),
            'language' => (string) old('language'),
            'source'   => old('source') === 'link' ? 'link' : 'file',
            'url'      => (string) old('url'),
            'active'   => $oldTemplate === 'new' ? true : (bool) old('is_active'),
            'file'     => $templateMap[$oldTemplate]['file'] ?? null,
        ] : $blankTemplate;
    @endphp

    <x-content-tabs :journal="$journal" active="templates" />

    <div x-data="{
            templateEditing: @js($oldTemplate),
            tpl: @js($oldState),
            templates: @js($templateMap),
            editTemplate(id) { this.tpl = { ...this.templates[id] }; this.templateEditing = id; },
         }">
    <x-panel title="Template manuskrip">
        <x-slot:actions>
            <x-button type="button" variant="gold" size="sm" x-on:click="editTemplate('new')">
                <x-icon name="plus" class="h-4 w-4" /> Template
            </x-button>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[0.6875rem] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th scope="col" class="px-5 py-3">Label</th>
                        <th scope="col" class="px-5 py-3">Jenis naskah</th>
                        <th scope="col" class="px-5 py-3">Bahasa</th>
                        <th scope="col" class="px-5 py-3">Berkas</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($templates as $template)
                        <tr class="hover:bg-cream/60">
                            <td class="px-5 py-4 font-semibold text-ink">{{ $template->label }}</td>
                            <td class="px-5 py-4 text-ink/80">{{ $template->manuscriptType?->name ?? 'Semua jenis' }}</td>
                            <td class="px-5 py-4 text-ink/80">{{ $languages[$template->language] ?? '-' }}</td>
                            <td class="px-5 py-4">
                                @if ($template->isLink())
                                    <a href="{{ $template->url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-medium text-ink underline decoration-gold underline-offset-2">
                                        {{ $template->sourceLabel() }} <x-icon name="external-link" class="h-3.5 w-3.5" />
                                    </a>
                                    <span class="block text-xs text-muted">Tautan</span>
                                @else
                                    <a href="{{ route('journal.manage.templates.download', [$journal, $template]) }}" class="font-medium text-ink underline decoration-gold underline-offset-2">{{ $template->file_name }}</a>
                                    <span class="block text-xs text-muted">{{ number_format(($template->file_size ?? 0) / 1024, 0, ',', '.') }} KB</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if ($template->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <button type="button" x-on:click="editTemplate('{{ $template->id }}')" class="{{ $iconBtn }}" title="Ubah template" aria-label="Ubah template {{ $template->label }}">
                                        <x-icon name="pen-line" class="h-4 w-4" />
                                    </button>
                                    <form method="POST" action="{{ route('journal.manage.templates.destroy', [$journal, $template]) }}"
                                          data-confirm="{{ $template->isLink() ? 'Hapus template '.$template->label.' secara permanen?' : 'Hapus template '.$template->label.' beserta berkasnya secara permanen?' }} Untuk menyembunyikan sementara, cukup nonaktifkan.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="{{ $iconBtn }} text-bad! hover:bg-bad-soft!" title="Hapus template" aria-label="Hapus template {{ $template->label }}">
                                            <x-icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-muted">Belum ada template. Klik + Template untuk mengunggah berkas atau menambahkan tautan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-panel>

    {{-- Tambah dan ubah template: satu panel dipakai bersama --}}
    <x-side-panel model="templateEditing !== null" close="templateEditing = null" enctype="multipart/form-data" action-bind="templates[templateEditing]?.update_url"
                  title-bind="templateEditing === 'new' ? 'Template baru' : 'Ubah template'" submit-bind="templateEditing === 'new' ? 'Simpan template' : 'Simpan perubahan'" width="max-w-xl">
        <input type="hidden" name="_editing_template" x-bind:value="templateEditing">
        <input type="hidden" name="_method" value="PUT" x-bind:disabled="templateEditing === 'new'">

        <x-input size="compact" name="label" label="Label template" placeholder="Template Artikel Bahasa Indonesia" x-model="tpl.label" required />

        <div class="grid gap-5 sm:grid-cols-2">
            <x-select size="compact" name="manuscript_type_id" label="Jenis naskah" :options="$types" placeholder="Semua jenis" x-model="tpl.type" />
            <x-select size="compact" name="language" label="Bahasa" :options="$languages" placeholder="Tidak ditentukan" x-model="tpl.language" />
        </div>

        <fieldset>
            <legend class="mb-1.5 text-sm font-semibold text-ink">Sumber template</legend>
            <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-ink">
                <label class="flex items-center gap-2"><input type="radio" name="source" value="file" x-model="tpl.source" class="accent-gold"> Unggah berkas</label>
                <label class="flex items-center gap-2"><input type="radio" name="source" value="link" x-model="tpl.source" class="accent-gold"> Tautan (mis. Google Docs)</label>
            </div>
        </fieldset>

        <div x-show="tpl.source === 'file'">
            <x-file-upload :max-size="10 * 1024 * 1024" name="file" label="Berkas template" accept=".docx,.doc,.odt,.rtf,.pdf"
                           hint="DOCX, DOC, ODT, RTF, atau PDF. Maksimal 10 MB. Saat mengubah, kosongkan bila berkas tidak diganti."
                           existing-bind="tpl.file" reset-on="templateEditing" x-bind:required="tpl.source === 'file' && ! tpl.file" />
        </div>

        <div x-show="tpl.source === 'link'" x-cloak>
            <x-input size="compact" name="url" type="url" label="Tautan template" placeholder="https://docs.google.com/document/d/..." x-model="tpl.url"
                     hint="Pastikan tautan dapat dibuka calon author (mis. Google Docs dengan akses &quot;siapa saja yang memiliki tautan&quot;)." x-bind:required="tpl.source === 'link'" />
        </div>

        <label class="flex items-start gap-3 text-sm text-ink" x-show="templateEditing !== 'new'" x-cloak>
            <input type="checkbox" name="is_active" value="1" x-model="tpl.active" x-bind:disabled="templateEditing === 'new'" class="mt-0.5 h-4 w-4 rounded border-control accent-gold">
            <span class="font-semibold">Template aktif</span>
        </label>
    </x-side-panel>
    </div>
</x-layouts.app>
