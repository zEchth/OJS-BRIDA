{{-- components/table.blade.php
     Pemakaian:
       <x-table>
           <x-slot:head><tr><th scope="col" class="px-5 py-3">Kolom</th></tr></x-slot:head>
           <tr><td class="px-5 py-4">Isi</td></tr>
       </x-table>
     Kepala tabel sand, pemisah baris halus, baris menyala emas lembut saat disorot. --}}
<div {{ $attributes->merge(['class' => 'overflow-x-auto']) }}>
    <table class="w-full text-left text-sm">
        <thead class="border-b border-line bg-sand/80 text-[0.6875rem] font-bold uppercase tracking-wide text-ink/70">
            {{ $head ?? '' }}
        </thead>
        <tbody class="divide-y divide-line [&>tr]:transition-colors [&>tr:hover]:bg-gold-soft/40">
            {{ $slot }}
        </tbody>
    </table>
</div>
