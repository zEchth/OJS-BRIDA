@props(['status'])

@php
    $map = [
        'active'         => ['Aktif', 'ok'],
        'pending_config' => ['Pending config', 'warn'],
        'archived'       => ['Archived', 'bad'],
    ];

    [$label, $tone] = $map[$status] ?? [$status, 'neutral'];
@endphp

<x-badge :tone="$tone">{{ $label }}</x-badge>