{{-- components/radio-card.blade.php
     Pilihan tunggal berbentuk kartu. Pakai beberapa kartu dengan name yang sama.
     Props : name, value, label, description, checked, compact (ukuran lebih kecil). Atribut lain (x-model, ...) diteruskan ke <input>. --}}
@props(['name', 'value', 'label', 'description' => null, 'checked' => false, 'compact' => false])

<label class="group relative block cursor-pointer">
    <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($checked) {{ $attributes->merge(['class' => 'peer sr-only']) }}>

    <span class="flex h-full items-start {{ $compact ? 'gap-2.5 p-3' : 'gap-3 p-4' }} rounded-lg border border-line-strong bg-white shadow-xs transition duration-200 hover:border-gold/50 peer-checked:border-gold peer-checked:bg-gold-soft peer-checked:ring-2 peer-checked:ring-gold/30 peer-focus-visible:ring-2 peer-focus-visible:ring-gold/60 peer-focus-visible:ring-offset-2">
        <span class="mt-0.5 flex {{ $compact ? 'h-4 w-4' : 'h-5 w-5' }} shrink-0 items-center justify-center rounded-full border border-control bg-white transition duration-200 group-has-[:checked]:border-gold group-has-[:checked]:bg-gold" aria-hidden="true">
            <span class="{{ $compact ? 'h-1.5 w-1.5' : 'h-2 w-2' }} scale-0 rounded-full bg-white transition duration-200 group-has-[:checked]:scale-100"></span>
        </span>
        <span class="min-w-0">
            <span class="block {{ $compact ? 'text-[0.8125rem]' : 'text-sm' }} font-semibold text-ink">{{ $label }}</span>
            @if ($description)
                <span class="mt-0.5 block {{ $compact ? 'text-[0.6875rem]' : 'text-xs' }} leading-snug text-ink/70">{{ $description }}</span>
            @endif
        </span>
    </span>
</label>
