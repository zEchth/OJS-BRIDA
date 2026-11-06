@php
    // Berkas yang tidak ada di folder public/ otomatis dilewati
    $icons = [
        ['rel' => 'icon',             'file' => 'favicon.ico',          'sizes' => '32x32'],
        ['rel' => 'icon',             'file' => 'favicon.svg',          'type'  => 'image/svg+xml'],
        ['rel' => 'apple-touch-icon', 'file' => 'apple-touch-icon.png'],
    ];
@endphp

@foreach ($icons as $icon)
    @if (file_exists(public_path($icon['file'])))
        <link
            rel="{{ $icon['rel'] }}"
            href="{{ asset($icon['file']) }}?v={{ filemtime(public_path($icon['file'])) }}"
            @isset($icon['type']) type="{{ $icon['type'] }}" @endisset
            @isset($icon['sizes']) sizes="{{ $icon['sizes'] }}" @endisset
        >
    @endif
@endforeach