{{-- components/tab-list.blade.php -- Baris bergaris tempat <x-tab>. `nav` = baris tautan antarhalaman (<nav>); tanpa itu
     daftar tab dalam satu halaman (role="tablist"). Jarak ke isi diberikan pemanggil lewat class. --}}
@props(['label', 'nav' => false])

@php $tag = $nav ? 'nav' : 'div'; @endphp

<{{ $tag }} {{ $attributes->merge(['class' => 'scroll-x-fancy flex gap-1 border-b border-line', 'aria-label' => $label] + ($nav ? [] : ['role' => 'tablist'])) }}>
    {{ $slot }}
</{{ $tag }}>
