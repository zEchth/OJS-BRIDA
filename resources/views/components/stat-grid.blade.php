@props(['stats'])

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($stats as $stat)
        <x-stat-card
            :label="$stat['label']"
            :value="$stat['value']"
            :tone="$stat['tone'] ?? null"
            :hint="$stat['hint'] ?? null"
        />
    @endforeach
</div>