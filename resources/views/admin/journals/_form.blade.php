{{-- admin/journals/_form.blade.php --}}
<form method="POST" action="{{ $action }}" class="space-y-6"
      x-data="{ dirty: false }" @input="dirty = true" @change="dirty = true">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @include('admin.journals._fields')

    {{-- Bilah simpan menempel di bawah layar supaya selalu terjangkau pada form panjang --}}
    <div class="sticky bottom-4 z-20 flex flex-wrap items-center gap-3 rounded-xl border border-line-strong bg-white/90 px-4 py-3 shadow-pop backdrop-blur-md">
        <p class="flex items-center gap-2 text-sm font-medium text-ink" aria-live="polite">
            <span x-show="dirty" x-cloak class="flex items-center gap-2">
                <span class="h-2 w-2 rounded-full bg-gold" aria-hidden="true"></span>
                Ada perubahan yang belum disimpan
            </span>
        </p>

        <div class="ml-auto flex gap-3">
            <x-button variant="outline" :href="$cancelUrl ?? route('admin.journals.index')">Batal</x-button>
            <x-button type="submit" variant="gold">{{ $submitLabel }}</x-button>
        </div>
    </div>
</form>
