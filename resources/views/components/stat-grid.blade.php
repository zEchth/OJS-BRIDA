{{-- components/stat-grid.blade.php
     $stats : [['label'=>..., 'value'=>..., 'tone'=>?, 'hint'=>?, 'icon'=>?, 'href'=>?], ...]
     Jumlah kolom menyesuaikan jumlah kartu supaya baris terakhir tidak pincang. --}}
@props(['stats'])

@php
    $count = count($stats);
    $cols = match (true) {
        $count <= 2  => 'sm:grid-cols-2',
        $count === 3 => 'sm:grid-cols-2 lg:grid-cols-3',
        $count >= 5  => 'grid-cols-2 lg:grid-cols-3 xl:grid-cols-5',
        default      => 'grid-cols-2 xl:grid-cols-4',
    };
@endphp

<div {{ $attributes->merge(['class' => 'grid gap-4 '.$cols]) }}>
    @foreach ($stats as $stat)
        <x-stat-card
            :label="$stat['label']"
            :value="$stat['value']"
            :tone="$stat['tone'] ?? null"
            :hint="$stat['hint'] ?? null"
            :icon="$stat['icon'] ?? null"
            :href="$stat['href'] ?? null"
            :delay="$loop->index * 70"
        />
    @endforeach
</div>
