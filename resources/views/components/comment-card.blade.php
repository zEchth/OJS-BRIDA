{{-- components/comment-card.blade.php
     Kartu komentar/catatan dengan penanda penulis: nama, badge peran, dan waktu, lalu isi di bawahnya.
     Props : name (nama penulis), role (label peran, mis. Copy Editor), tone (warna badge peran: neutral|ok|warn|bad|gold|info|navy), at (waktu terformat, opsional)
     Slot  : isi komentar (teks). --}}
@props(['name', 'role' => null, 'tone' => 'neutral', 'at' => null])

<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-lg border border-line bg-white text-sm']) }}>
    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 border-b border-line px-4 py-2.5">
        <span class="font-semibold text-ink">{{ $name }}</span>
        @if ($role)
            <x-badge :tone="$tone">{{ $role }}</x-badge>
        @endif
        @if ($at)
            <span class="ml-auto text-xs text-muted">{{ $at }}</span>
        @endif
    </div>
    <div class="whitespace-pre-line px-4 py-3 text-ink/90">{!! trim((string) $slot) !!}</div>
</div>
