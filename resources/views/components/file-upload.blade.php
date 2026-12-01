{{-- components/file-upload.blade.php
     Kolom unggah berkas: zona seret-lepas yang juga bisa dipakai lewat papan ketik, daftar berkas terpilih dengan tombol hapus,
     validasi jenis dan ukuran di sisi klien, serta pesan galat server. Terinspirasi blok File Upload dari Arc UI (uiarc.dev).
     Props : name, label, hint (teks bantu, ditautkan lewat aria-describedby), accept (ekstensi atau MIME, dipisah koma),
             maxSize (byte; berkas lebih besar tampil dengan galat dan tidak dikirim; bawaan batas server 50 MB, karena
             permintaan di atas 55 MB ditolak nginx/Caddy sebelum sampai ke aplikasi), multiple (bawaan false: berkas baru menggantikan yang lama),
             size (md | sm; sm = zona satu baris untuk bilah form ringkas),
             existing (berkas yang sudah tersimpan: ['name' => ..., 'url' => ..., 'thumb' => ...]; tampil sebagai baris di bawah zona),
             existingBind (ekspresi Alpine yang menghasilkan array seperti di atas atau null, untuk panel yang isinya berganti),
             removeName (nama input tersembunyi yang dikirim bernilai 1 bila berkas lama dihapus, mis. remove_cover; tanpa ini berkas lama hanya bisa diganti),
             resetOn (ekspresi Alpine; pilihan berkas dibersihkan setiap nilainya berubah),
             zoneClass (kelas tambahan untuk zona unggah, mis. "py-6!" untuk memperbesar tinggi),
             submit (true = baris berkas valid mendapat tombol "Unggah" sebagai tombol kirim form; tombol X membatalkan pilihan.
             Agar tidak lupa ditekan, baris berlatar kuning bertulisan "Belum diunggah", tombolnya berdenyut tiga kali,
             dan browser memperingatkan bila halaman ditinggalkan sebelum berkas diunggah.
             false = berkas ikut terkirim saat form disimpan; form wajib punya tombol "Simpan ...", dan baris berlatar biru
             bertulisan "Belum tersimpan, tekan Simpan" tanpa tanda centang),
             id (bawaan name; wajib unik bila beberapa kolom ber-name sama ada di satu halaman),
             showError (bawaan true; false = galat server untuk name ini milik kolom lain di halaman yang sama)
     Atribut lain (required, x-bind:required, disabled, ...) diteruskan ke <input type="file">.
     Form induk wajib memakai enctype="multipart/form-data"; input berkas asli tetap ikut terkirim seperti biasa. --}}
@props(['name', 'label' => null, 'hint' => null, 'accept' => null, 'maxSize' => null, 'multiple' => false, 'size' => 'md', 'submit' => false, 'existing' => null, 'existingBind' => null, 'removeName' => null, 'resetOn' => null, 'zoneClass' => '', 'id' => null, 'showError' => true])

@php
    $maxSize   ??= \App\Models\SubmissionFile::SUPPLEMENTARY_MAX_KB * 1024;
    $small       = $size === 'sm';
    $inputId     = $id ?? $name;
    $hasError    = $showError && $errors->has($name);
    $required    = $attributes->has('required');
    $describedBy = $hasError ? $inputId.'-error' : ($hint ? $inputId.'-hint' : null);
    $zoneId      = $inputId.'-zone';
    $effects     = array_filter([
        $existingBind ? 'existing = '.$existingBind.'; removed = false' : null,
        $resetOn ? 'reset('.$resetOn.')' : null,
    ]);
@endphp

<div class="group min-w-0" x-data="fileUpload({ accept: @js($accept), maxSize: @js($maxSize), multiple: @js((bool) $multiple), submit: @js((bool) $submit), existing: @js($existing) })"
     @if ($effects) x-effect="{{ implode('; ', $effects) }}" @endif>
    @if ($label)
        <label for="{{ $zoneId }}" class="{{ $small ? 'mb-1 text-xs' : 'mb-1.5 text-sm' }} flex items-center gap-1 font-semibold text-ink">
            {{ $label }}
            @if ($required)
                <span class="text-bad" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div id="{{ $zoneId }}" x-ref="zone" role="button" tabindex="0"
         @if ($attributes->has('disabled')) aria-disabled="true" @endif
         @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
         x-on:click="open()"
         x-on:keydown.enter.prevent="open()"
         x-on:keydown.space.prevent="open()"
         x-on:dragover.prevent="dragging = true"
         x-on:dragleave.prevent="dragging = false"
         x-on:drop.prevent="onDrop($event)"
         class="flex cursor-pointer items-center justify-center gap-3 rounded-md border border-dashed bg-white text-center text-ink transition duration-200 hover:border-gold hover:bg-gold-soft/40 focus:outline-none focus-visible:ring-4 focus-visible:ring-gold/20 {{ $small ? 'px-3 py-2 text-xs' : 'flex-col px-4 py-6 text-sm sm:flex-row sm:text-left' }} {{ $hasError ? 'border-bad' : 'border-control' }} {{ $zoneClass }}"
         x-bind:class="dragging ? 'border-gold bg-gold-soft/60' : ''">
        <x-icon name="upload" class="{{ $small ? 'h-4 w-4' : 'h-6 w-6' }} shrink-0 text-gold-dark" />
        <span class="min-w-0">
            <span class="block font-semibold" x-text="dragging ? 'Lepaskan untuk menambah berkas' : 'Pilih berkas atau seret ke sini'">Pilih berkas atau seret ke sini</span>
            @unless ($small)
                <span class="mt-0.5 block text-xs font-normal text-muted">{{ $multiple ? 'Boleh lebih dari satu berkas.' : 'Satu berkas; berkas baru menggantikan yang dipilih.' }}</span>
            @endunless
        </span>
    </div>

    <input
        x-ref="input"
        id="{{ $inputId }}"
        name="{{ $name }}@if ($multiple)[]@endif"
        type="file"
        tabindex="-1"
        @if ($multiple) multiple @endif
        @if ($accept) accept="{{ $accept }}" @endif
        @if ($hasError) aria-invalid="true" @endif
        x-on:change="onPick($event)"
        {{ $attributes->merge(['class' => 'sr-only']) }}
    >

    <ul class="mt-2 space-y-1.5" x-show="existing || items.length" x-bind:data-upload-pending="pending" x-cloak>
        {{-- Berkas yang sudah tersimpan --}}
        <template x-if="existing">
            <li class="flex items-center gap-3 rounded-md border border-line-strong bg-white px-3 py-2 text-sm" x-bind:class="(removed || replaced) ? 'opacity-60' : ''">
                <template x-if="existing.thumb"><img x-bind:src="existing.thumb" alt="" class="h-10 w-10 shrink-0 rounded-md object-cover"></template>
                <template x-if="! existing.thumb"><x-icon name="file-text" class="h-4 w-4 shrink-0 text-muted" /></template>
                <span class="min-w-0 flex-1">
                    <template x-if="existing.url">
                        <a x-bind:href="existing.url" target="_blank" rel="noopener" class="block truncate font-semibold text-ink underline decoration-gold underline-offset-2" x-bind:class="removed ? 'line-through' : ''" x-text="existing.name"></a>
                    </template>
                    <template x-if="! existing.url">
                        <span class="block truncate font-semibold text-ink" x-bind:class="removed ? 'line-through' : ''" x-text="existing.name"></span>
                    </template>
                    <span class="block text-xs" x-bind:class="removed ? 'font-medium text-bad' : 'text-muted'"
                          x-text="removed ? 'Akan dihapus saat disimpan' : (replaced ? 'Akan diganti dengan berkas baru' : 'Tersimpan')"></span>
                </span>
                @if ($removeName)
                    <input type="hidden" name="{{ $removeName }}" value="1" x-bind:disabled="! removed">
                    <button type="button" x-show="! removed" x-bind:disabled="replaced" x-on:click="removed = true; status = 'Berkas ' + existing.name + ' akan dihapus saat disimpan.'"
                            class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-bad focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 disabled:opacity-40"
                            title="Hapus berkas ini" x-bind:aria-label="'Hapus ' + existing.name">
                        <x-icon name="trash" class="h-4 w-4" />
                    </button>
                    <button type="button" x-show="removed" x-cloak x-on:click="removed = false"
                            class="rounded-md px-2 py-1 text-xs font-semibold text-gold-dark transition hover:bg-gold-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50">
                        Batalkan
                    </button>
                @endif
            </li>
        </template>

        {{-- Berkas yang baru dipilih --}}
        <template x-for="(item, index) in items" :key="item.id">
            <li class="flex flex-wrap items-center gap-3 rounded-md border px-3 py-2 text-sm"
                x-transition.opacity.duration.150ms
                x-bind:class="item.error ? 'border-bad/40 bg-bad-soft/40' : (submitMode ? 'border-warn/50 bg-warn-soft' : 'border-info/40 bg-info-soft')">
                <template x-if="item.preview"><img x-bind:src="item.preview" alt="" class="h-10 w-10 shrink-0 rounded-md object-cover"></template>
                <template x-if="! item.preview"><x-icon name="file-text" class="h-4 w-4 shrink-0 text-muted" /></template>
                <span class="min-w-0 flex-1 basis-40">
                    <span class="block truncate font-semibold text-ink" x-text="item.file.name"></span>
                    <span class="block text-xs" x-bind:class="item.error ? 'font-medium text-bad' : (submitMode ? 'font-semibold text-warn' : 'font-semibold text-info')" x-text="item.error || formatSize(item.file.size) + (submitMode ? ' · Belum diunggah' : ' · Belum tersimpan, tekan Simpan')"></span>
                </span>
                <span class="ml-auto flex shrink-0 items-center gap-2">
                    @if ($submit)
                        <button type="submit" x-show="! item.error" title="Unggah berkas ini" x-bind:aria-label="'Unggah ' + item.file.name"
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-md bg-ok px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-ok/85 focus:outline-none focus-visible:animate-none focus-visible:ring-2 focus-visible:ring-ok/50 focus-visible:ring-offset-2 motion-safe:animate-pulse-ring">
                            <x-icon name="check" class="h-4 w-4" />
                            Unggah
                        </button>
                    @endif
                    <button type="button" data-file-remove x-on:click="remove(index)"
                            class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-bad focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50"
                            x-bind:title="submitMode ? 'Batalkan pilihan' : 'Hapus berkas'" x-bind:aria-label="(submitMode ? 'Batalkan ' : 'Hapus ') + item.file.name">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </span>
            </li>
        </template>
    </ul>

    <p class="sr-only" role="status" aria-live="polite" x-text="status"></p>

    @if ($hint && ! $hasError)
        <p id="{{ $inputId }}-hint" class="mt-1.5 text-xs text-muted">{{ $hint }}</p>
    @endif

    @if ($hasError)
        <p id="{{ $inputId }}-error" class="mt-1.5 text-xs font-medium text-bad">{{ $errors->first($name) }}</p>
    @endif
</div>
