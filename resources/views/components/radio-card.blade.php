{{-- components/radio-card.blade.php
     Pilihan tunggal berbentuk kartu. Pakai beberapa kartu dengan name yang sama.
     Props : name, value, label, description, checked. Atribut lain (x-model, ...) diteruskan ke <input>. --}}
@props(['name', 'value', 'label', 'description' => null, 'checked' => false])

<label class="group relative block cursor-pointer">
    <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($checked) {{ $attributes->merge(['class' => 'peer sr-only']) }}>

    <span class="flex h-full items-start gap-3 rounded-lg border border-line-strong bg-white p-4 shadow-xs transition duration-200 hover:border-gold/50 peer-checked:border-gold peer-checked:bg-gold-soft peer-checked:ring-2 peer-checked:ring-gold/30 peer-focus-visible:ring-2 peer-focus-visible:ring-gold/60 peer-focus-visible:ring-offset-2">
        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-control bg-white transition duration-200 group-has-[:checked]:border-gold group-has-[:checked]:bg-gold" aria-hidden="true">
            <span class="h-2 w-2 scale-0 rounded-full bg-white transition duration-200 group-has-[:checked]:scale-100"></span>
        </span>
        <span class="min-w-0">
            <span class="block text-sm font-semibold text-ink">{{ $label }}</span>
            @if ($description)
                <span class="mt-0.5 block text-xs leading-snug text-ink/70">{{ $description }}</span>
            @endif
        </span>
    </span>
</label>
