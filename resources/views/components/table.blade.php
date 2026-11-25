{{-- components/table.blade.php
     Pemakaian:
       <x-table>
           <x-slot:head><tr><th scope="col" class="px-5 py-3">Kolom</th></tr></x-slot:head>
           <tr><td class="px-5 py-4">Isi</td></tr>
       </x-table>
     Kepala tabel sand, pemisah baris halus, baris menyala emas lembut saat disorot.
     Prop reorderable: badan tabel menjadi daftar seret-urutkan (reorderList); baris diberi data-reorder-item dan <x-reorder-handle>. --}}
@props(['reorderable' => false])

<div {{ $attributes->merge(['class' => 'overflow-x-auto']) }}>
    <table class="w-full text-left text-sm">
        <thead class="border-b border-line bg-sand/80 eyebrow font-bold text-ink-soft">
            {{ $head ?? '' }}
        </thead>
        <tbody class="divide-y divide-line [&>tr]:transition-colors [&>tr:hover]:bg-gold-soft/40" @if ($reorderable) x-data="reorderList()" @endif>
            {{ $slot }}
        </tbody>
    </table>
</div>
