{{-- components/dropdown-field.blade.php
     Dropdown ukuran compact (text-sm) yang bisa dipakai ulang, dengan dua sumber opsi:
       options = [nilai => teks]             opsi statis dari server
       items   = "ekspresi Alpine"           opsi dinamis dari data x-data induk, tiap butir {id, name}
     Props : name, label, options, items, placeholder, hint, value (nilai awal opsi statis)
     Atribut lain (x-model, x-on:change, required, disabled, ...) diteruskan ke <select>. --}}
@props(['name', 'label' => null, 'options' => [], 'items' => null, 'placeholder' => 'Pilih', 'hint' => null, 'value' => null])

<x-select :name="$name" :label="$label" :options="$options" :placeholder="$placeholder" :hint="$hint" :value="$value" size="compact" {{ $attributes }}>
    @if ($items)
        <template x-for="item in ({{ $items }})" :key="item.id">
            <option :value="item.id" x-text="item.name" :selected="String($el.closest('select')._x_model?.get() ?? '') === String(item.id)"></option>
        </template>
    @endif
</x-select>
