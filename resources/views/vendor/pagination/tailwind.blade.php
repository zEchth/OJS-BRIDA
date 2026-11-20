{{-- vendor/pagination/tailwind.blade.php -- Navigasi halaman bergaya OJS BRIDA.
     Menimpa tampilan bawaan Laravel: tanpa ringkasan "Menampilkan x sampai y" (sudah ada di bilah bawah tabel),
     halaman aktif berwarna navy, di ponsel hanya Sebelumnya / Halaman x dari y / Berikutnya. --}}
@if ($paginator->hasPages())
    @php
        $item   = 'inline-flex h-9 min-w-9 items-center justify-center border px-3 text-sm font-semibold transition-colors focus:outline-none focus-visible:z-10 focus-visible:ring-2 focus-visible:ring-gold/60';
        $idle   = 'border-line-strong bg-white text-ink hover:bg-sand';
        $off    = 'cursor-not-allowed border-line-strong bg-sand/60 text-ink/40';
        $static = 'cursor-default border-line-strong bg-white';
        $active = 'border-navy bg-navy text-white';
    @endphp
    <nav role="navigation" aria-label="Navigasi halaman" class="flex items-center">
        <span class="inline-flex -space-x-px rounded-md shadow-xs">
            {{-- Sebelumnya --}}
            @if ($paginator->onFirstPage())
                <span class="{{ $item }} {{ $off }} rounded-l-md" aria-disabled="true" aria-label="Halaman sebelumnya">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.7 5.3a1 1 0 0 1 0 1.4L9.4 10l3.3 3.3a1 1 0 1 1-1.4 1.4l-4-4a1 1 0 0 1 0-1.4l4-4a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $item }} {{ $idle }} rounded-l-md" aria-label="Halaman sebelumnya">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.7 5.3a1 1 0 0 1 0 1.4L9.4 10l3.3 3.3a1 1 0 1 1-1.4 1.4l-4-4a1 1 0 0 1 0-1.4l4-4a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                </a>
            @endif

            {{-- Ponsel: penunjuk halaman ringkas --}}
            <span class="{{ $item }} {{ $static }} text-ink-soft sm:hidden" aria-live="polite">Hal. {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

            {{-- Nomor halaman --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="{{ $item }} {{ $static }} hidden text-ink/50 sm:inline-flex">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="{{ $item }} {{ $active }} hidden sm:inline-flex" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="{{ $item }} {{ $idle }} hidden sm:inline-flex" aria-label="Ke halaman {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Berikutnya --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $item }} {{ $idle }} rounded-r-md" aria-label="Halaman berikutnya">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.3 14.7a1 1 0 0 1 0-1.4l3.3-3.3-3.3-3.3a1 1 0 0 1 1.4-1.4l4 4a1 1 0 0 1 0 1.4l-4 4a1 1 0 0 1-1.4 0Z" clip-rule="evenodd"/></svg>
                </a>
            @else
                <span class="{{ $item }} {{ $off }} rounded-r-md" aria-disabled="true" aria-label="Halaman berikutnya">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.3 14.7a1 1 0 0 1 0-1.4l3.3-3.3-3.3-3.3a1 1 0 0 1 1.4-1.4l4 4a1 1 0 0 1 0 1.4l-4 4a1 1 0 0 1-1.4 0Z" clip-rule="evenodd"/></svg>
                </span>
            @endif
        </span>
    </nav>
@endif
