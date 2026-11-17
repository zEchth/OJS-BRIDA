{{-- components/stat-grid.blade.php
     $stats : [['label'=>..., 'value'=>..., 'tone'=>?, 'hint'=>?, 'icon'=>?, 'href'=>?], ...]
     Semua kartu selalu satu baris penuh (jumlah kolom = jumlah kartu); di layar kecil jadi dua kolom. --}}
@props(['stats'])

@php
    $count = count($stats);
    $cols = match (true) {
        $count <= 1  => '',
        $count === 2 => 'sm:grid-cols-2',
        $count === 3 => 'sm:grid-cols-3',
        $count === 4 => 'grid-cols-2 lg:grid-cols-4',
        $count === 5 => 'grid-cols-2 lg:grid-cols-5',
        default      => 'grid-cols-2 lg:grid-cols-6',
    };
@endphp

<div {{ $attributes->merge(['class' => 'grid gap-3 '.$cols]) }}>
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

<hr class="mt-5 border-line-strong">
