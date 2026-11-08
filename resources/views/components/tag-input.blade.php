{{-- components/tag-input.blade.php
     Isian kata kunci dalam satu kolom: ketik lalu tekan Enter (atau koma) untuk menjadikannya tag; tombol x menghapus tag.
     Backspace pada kolom kosong menghapus tag terakhir. Tiap tag dikirim sebagai name[].
     Props : name, label, tags (array nilai awal), max (batas jumlah), maxLength (batas karakter per tag), hint, placeholder --}}
@props(['name', 'label' => null, 'tags' => [], 'max' => 8, 'maxLength' => 60, 'hint' => null, 'placeholder' => 'Masukkan kata kunci lalu tekan Enter'])

@php
    $hasError = $errors->has($name) || $errors->has($name.'.*');
@endphp

<div class="group"
     x-data="{
         tags: @js(array_values($tags)),
         text: '',
         max: {{ (int) $max }},
         add() {
             const value = this.text.replace(/[,;]+/g, ' ').replace(/\s+/g, ' ').trim().slice(0, {{ (int) $maxLength }});
             this.text = '';
             if (! value || this.tags.length >= this.max) { return; }
             if (! this.tags.some(tag => tag.toLowerCase() === value.toLowerCase())) { this.tags.push(value); }
         },
         remove(index) { this.tags.splice(index, 1); },
     }">
    @if ($label)
        <label for="{{ $name }}-input" class="mb-1.5 flex items-center gap-1 text-sm font-semibold text-ink transition-colors group-focus-within:text-gold-dark">{{ $label }}</label>
    @endif

    <div class="flex flex-wrap items-center gap-1.5 rounded-md border bg-white px-2.5 py-1.5 shadow-xs transition duration-200 focus-within:border-gold focus-within:ring-4 focus-within:ring-gold/20 {{ $hasError ? 'border-bad' : 'border-control hover:border-ink/60' }}"
         x-on:click="$refs.field.focus()">
        <template x-for="(tag, index) in tags" :key="tag">
            <span class="inline-flex items-center gap-1 rounded-md bg-gold-soft py-1 pl-2.5 pr-1 text-sm font-medium text-gold-dark">
                <span x-text="tag"></span>
                <button type="button" class="rounded p-0.5 text-gold-dark/70 transition hover:bg-gold/20 hover:text-gold-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60"
                        x-on:click.stop="remove(index)" x-bind:aria-label="'Hapus ' + tag">
                    <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
                <input type="hidden" name="{{ $name }}[]" x-bind:value="tag">
            </span>
        </template>

        <input type="text" id="{{ $name }}-input" x-ref="field" x-model="text" autocomplete="off"
               x-bind:disabled="tags.length >= max"
               x-bind:placeholder="tags.length >= max ? 'Batas ' + max + ' kata kunci tercapai' : (tags.length ? '' : @js($placeholder))"
               x-on:keydown.enter.prevent="add()"
               x-on:keydown.comma.prevent="add()"
               x-on:keydown.backspace="if (! text && tags.length) { remove(tags.length - 1) }"
               x-on:blur="add()"
               class="min-w-[8rem] flex-1 border-0 bg-transparent px-0.5 py-0.5 text-sm text-ink placeholder:text-muted focus:outline-none focus:ring-0">
    </div>

    @if ($hint && ! $hasError)
        <p class="mt-1.5 text-xs text-muted">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p>
    @enderror
    @error($name.'.*')
        <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p>
    @enderror
</div>
