{{-- components/panel.blade.php
     Props : title, subtitle, note (teks kecil di kanan judul), meta (keterangan kecil rata kanan di header, mis. waktu dikirim), icon (diterima tetapi tidak ditampilkan; header selalu memakai garis vertikal emas), hover (kartu naik saat disorot; pakai hanya bila panel bisa diklik)
     Slot  : default, actions (kanan judul; turun ke baris sendiri, tetap rata kanan, bila judul tinggal sempit), footer (bilah bawah) --}}
@props(['title' => null, 'subtitle' => null, 'note' => null, 'meta' => null, 'icon' => null, 'hover' => false])

<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-xl border border-line-strong bg-white shadow-card transition duration-300 '.($hover ? 'hover:border-gold/40 hover:shadow-card-hover motion-safe:hover:-translate-y-0.5' : '')]) }}>
    @if ($title || $meta || isset($actions))
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-linear-to-b from-white to-cream/70 px-panel py-4">
            <div class="flex min-w-0 flex-1 basis-40 items-center gap-3">
                <span class="h-6 w-1 shrink-0 rounded-full bg-gold" aria-hidden="true"></span>

                <div class="min-w-0">
                    @if ($title)
                        <h2 class="truncate text-base font-bold tracking-tight text-ink">{{ $title }}@if ($note) <span class="ml-1 text-xs font-normal tracking-normal text-muted">{{ $note }}</span>@endif</h2>
                    @endif
                    @if ($subtitle)
                        <p class="mt-0.5 text-xs text-muted">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>

            @if ($meta)
                <p class="shrink-0 text-xs text-muted">{{ $meta }}</p>
            @endif

            @isset($actions)
                <div class="ml-auto flex max-w-full shrink-0 flex-wrap items-center justify-end gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    {{ $slot }}

    @isset($footer)
        <footer class="border-t border-line bg-sand/60 px-panel py-3 text-sm text-ink-soft">
            {{ $footer }}
        </footer>
    @endisset
</section>
