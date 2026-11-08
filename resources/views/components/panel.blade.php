{{-- components/panel.blade.php
     Props : title, subtitle, note (teks kecil di kanan judul), icon (opsional, nama ikon x-icon), hover (kartu naik saat disorot; pakai hanya bila panel bisa diklik)
     Slot  : default, actions (kanan judul), footer (bilah bawah) --}}
@props(['title' => null, 'subtitle' => null, 'note' => null, 'icon' => null, 'hover' => false])

<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-xl border border-line-strong bg-white shadow-card transition duration-300 '.($hover ? 'hover:border-gold/40 hover:shadow-card-hover motion-safe:hover:-translate-y-0.5' : '')]) }}>
    @if ($title || isset($actions))
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-linear-to-b from-white to-cream/70 px-5 py-4">
            <div class="flex min-w-0 flex-1 items-center gap-3">
                @if ($icon)
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gold-soft text-gold-dark">
                        <x-icon :name="$icon" class="h-[18px] w-[18px]" />
                    </span>
                @else
                    <span class="h-6 w-1 shrink-0 rounded-full bg-gold" aria-hidden="true"></span>
                @endif

                <div class="min-w-0">
                    @if ($title)
                        <h2 class="truncate text-base font-bold tracking-tight text-ink">{{ $title }}@if ($note) <span class="ml-1 text-xs font-normal tracking-normal text-muted">{{ $note }}</span>@endif</h2>
                    @endif
                    @if ($subtitle)
                        <p class="mt-0.5 text-xs text-muted">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>

            @isset($actions)
                <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    {{ $slot }}

    @isset($footer)
        <footer class="border-t border-line bg-sand/60 px-5 py-3 text-sm text-ink/80">
            {{ $footer }}
        </footer>
    @endisset
</section>
