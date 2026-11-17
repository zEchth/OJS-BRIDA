{{-- Editor teks kaya (Tiptap). Isi dikirim sebagai HTML lewat input tersembunyi; server membersihkannya (App\Support\RichText). --}}
@props(['name', 'label' => null, 'value' => '', 'uploadUrl' => null, 'hint' => null, 'standalone' => false])

@php
    $current = $standalone ? $value : old($name, $value);
    $btn = 'inline-flex h-8 min-w-8 items-center justify-center rounded px-2 text-[0.8125rem] font-semibold text-ink/80 transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 disabled:opacity-40 pointer-coarse:h-10 pointer-coarse:min-w-10';
    $on  = 'bg-gold-soft text-ink';
@endphp

<div x-data="richEditor({ value: @js((string) $current), uploadUrl: @js($uploadUrl) })" class="min-w-0">
    @if ($label)
        <label class="mb-1.5 block text-sm font-semibold text-ink">{{ $label }}</label>
    @endif

    <input type="hidden" name="{{ $name }}" :value="html" value="{{ $current }}">

    <div class="rounded-md border border-line-strong bg-white focus-within:border-gold focus-within:ring-2 focus-within:ring-gold/30">
        <div class="flex flex-wrap items-center gap-0.5 border-b border-line bg-cream/60 px-2 py-1.5" role="toolbar" aria-label="Format teks">
            <button type="button" class="{{ $btn }} font-bold" :class="is('bold') && '{{ $on }}'" @click="run(c => c.toggleBold())" title="Tebal" aria-label="Tebal">B</button>
            <button type="button" class="{{ $btn }} italic" :class="is('italic') && '{{ $on }}'" @click="run(c => c.toggleItalic())" title="Miring" aria-label="Miring">I</button>
            <button type="button" class="{{ $btn }} underline" :class="is('underline') && '{{ $on }}'" @click="run(c => c.toggleUnderline())" title="Garis bawah" aria-label="Garis bawah">U</button>
            <button type="button" class="{{ $btn }} line-through" :class="is('strike') && '{{ $on }}'" @click="run(c => c.toggleStrike())" title="Coret" aria-label="Coret">S</button>

            <span class="mx-1 h-5 w-px bg-line-strong" aria-hidden="true"></span>

            <button type="button" class="{{ $btn }}" :class="is('paragraph') && '{{ $on }}'" @click="run(c => c.setParagraph())" title="Paragraf" aria-label="Paragraf">P</button>
            <button type="button" class="{{ $btn }}" :class="is('heading', { level: 2 }) && '{{ $on }}'" @click="run(c => c.toggleHeading({ level: 2 }))" title="Judul 2" aria-label="Judul 2">H2</button>
            <button type="button" class="{{ $btn }}" :class="is('heading', { level: 3 }) && '{{ $on }}'" @click="run(c => c.toggleHeading({ level: 3 }))" title="Judul 3" aria-label="Judul 3">H3</button>
            <button type="button" class="{{ $btn }}" :class="is('heading', { level: 4 }) && '{{ $on }}'" @click="run(c => c.toggleHeading({ level: 4 }))" title="Judul 4" aria-label="Judul 4">H4</button>

            <span class="mx-1 h-5 w-px bg-line-strong" aria-hidden="true"></span>

            <button type="button" class="{{ $btn }}" :class="is('bulletList') && '{{ $on }}'" @click="run(c => c.toggleBulletList())" title="Daftar berpoin" aria-label="Daftar berpoin">• Daftar</button>
            <button type="button" class="{{ $btn }}" :class="is('orderedList') && '{{ $on }}'" @click="run(c => c.toggleOrderedList())" title="Daftar bernomor" aria-label="Daftar bernomor">1. Daftar</button>
            <button type="button" class="{{ $btn }}" :class="is('blockquote') && '{{ $on }}'" @click="run(c => c.toggleBlockquote())" title="Kutipan" aria-label="Kutipan">“ ”</button>
            <button type="button" class="{{ $btn }}" @click="run(c => c.setHorizontalRule())" title="Garis pemisah" aria-label="Garis pemisah">—</button>

            <span class="mx-1 h-5 w-px bg-line-strong" aria-hidden="true"></span>

            <button type="button" class="{{ $btn }}" :class="is('paragraph', { textAlign: 'left' }) && '{{ $on }}'" @click="run(c => c.setTextAlign('left'))" title="Rata kiri" aria-label="Rata kiri">Kiri</button>
            <button type="button" class="{{ $btn }}" :class="is('paragraph', { textAlign: 'center' }) && '{{ $on }}'" @click="run(c => c.setTextAlign('center'))" title="Rata tengah" aria-label="Rata tengah">Tengah</button>
            <button type="button" class="{{ $btn }}" :class="is('paragraph', { textAlign: 'right' }) && '{{ $on }}'" @click="run(c => c.setTextAlign('right'))" title="Rata kanan" aria-label="Rata kanan">Kanan</button>

            <span class="mx-1 h-5 w-px bg-line-strong" aria-hidden="true"></span>

            <button type="button" class="{{ $btn }}" :class="is('link') && '{{ $on }}'" @click="setLink()" title="Tautan" aria-label="Tautan">Tautan</button>
            <button type="button" class="{{ $btn }}" @click="run(c => c.insertTable({ rows: 3, cols: 3, withHeaderRow: true }))" title="Sisipkan tabel" aria-label="Sisipkan tabel">Tabel</button>
            <template x-if="is('table')">
                <span class="inline-flex items-center gap-0.5">
                    <button type="button" class="{{ $btn }}" @click="run(c => c.addRowAfter())" title="Tambah baris" aria-label="Tambah baris">+ Baris</button>
                    <button type="button" class="{{ $btn }}" @click="run(c => c.addColumnAfter())" title="Tambah kolom" aria-label="Tambah kolom">+ Kolom</button>
                    <button type="button" class="{{ $btn }}" @click="run(c => c.deleteRow())" title="Hapus baris" aria-label="Hapus baris">− Baris</button>
                    <button type="button" class="{{ $btn }}" @click="run(c => c.deleteColumn())" title="Hapus kolom" aria-label="Hapus kolom">− Kolom</button>
                    <button type="button" class="{{ $btn }} text-bad" @click="run(c => c.deleteTable())" title="Hapus tabel" aria-label="Hapus tabel">Hapus tabel</button>
                </span>
            </template>
            @if ($uploadUrl)
                <label class="{{ $btn }} cursor-pointer" :class="uploading && 'opacity-50'" title="Sisipkan gambar (JPG, PNG, WEBP, maks. 5 MB)">
                    <span x-text="uploading ? 'Mengunggah…' : 'Gambar'">Gambar</span>
                    <input type="file" class="sr-only" accept="image/jpeg,image/png,image/webp" @change="pickImage($event)" :disabled="uploading">
                </label>
            @endif

            <span class="mx-1 h-5 w-px bg-line-strong" aria-hidden="true"></span>

            <button type="button" class="{{ $btn }}" @click="run(c => c.undo())" title="Urungkan" aria-label="Urungkan">↶</button>
            <button type="button" class="{{ $btn }}" @click="run(c => c.redo())" title="Ulangi" aria-label="Ulangi">↷</button>
        </div>

        <div x-ref="surface" class="max-h-[32rem] overflow-y-auto"></div>
    </div>

    <p x-show="error" x-cloak x-text="error" class="mt-1.5 text-xs font-medium text-bad" role="alert"></p>
    @error($name)
        <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p>
    @enderror
    @if ($hint)
        <p class="mt-1.5 text-xs text-muted">{{ $hint }}</p>
    @endif
</div>
