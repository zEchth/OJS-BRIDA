{{-- components/table-toolbar.blade.php -- Bilah alat tabel di dalam kartu, di bawah kepala kartu: formulir pencarian dan
     filter (data-auto-submit) beserta <x-filter-chips>. Tombol tambah atau kirim tidak di sini, melainkan di slot
     actions kepala kartunya. --}}
<div {{ $attributes->class('border-b border-line px-panel py-3') }}>
    {{ $slot }}
</div>
