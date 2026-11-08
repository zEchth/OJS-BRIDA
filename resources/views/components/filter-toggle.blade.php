{{-- components/filter-toggle.blade.php
     Kotak centang untuk bilah filter, setinggi kolom cari dan dropdown compact.
     Props : name, label, checked. Nilai terkirim "1" bila dicentang. --}}
@props(['name', 'label', 'checked' => false])

<label {{ $attributes->merge(['class' => 'flex cursor-pointer select-none items-center gap-2 rounded-md border border-line-strong bg-white px-3 py-2 text-sm font-semibold text-ink shadow-xs transition duration-200 hover:border-ink/60 has-[:checked]:border-gold has-[:checked]:bg-gold-soft has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-gold/20']) }}>
    <input type="checkbox" name="{{ $name }}" value="1" @checked($checked) class="h-4 w-4 rounded border-control accent-gold focus:outline-none">
    {{ $label }}
</label>
