{{-- components/file-card.blade.php
     Baris berkas/lampiran tanpa border sendiri; bungkus daftarnya dengan <ul class="divide-y divide-line overflow-hidden rounded-lg border border-line-strong bg-white"> supaya semua lampiran satu grup dipisah garis horizontal.
     Kartu berkas/lampiran: ikon lampiran, nama tertaut berwarna biru (bergaris bawah saat hover), keterangan, ukuran, tombol unduh, dan ikon hapus opsional.
     Dipakai untuk daftar submission, lampiran review, lampiran keputusan, revisi, copyediting, dan galley.
     Props : name, url (alamat unduh), caption (keterangan di bawah nama, opsional), size (ukuran terformat, opsional),
             deleteAction (alamat route DELETE; tanpa ini tidak ada ikon hapus), confirm (pesan konfirmasi hapus),
             deleteDisabled (ikon hapus tampil tetapi nonaktif), deleteTitle (teks bantuan ikon hapus, mis. alasan nonaktif)
     Slot  : isi tambahan sebelum ukuran, mis. <x-badge>
     Tautan beratribut download agar mengunduh tidak memicu peringatan "berkas belum diunggah" dari <x-file-upload submit>. --}}
@props(['name', 'url', 'caption' => null, 'size' => null, 'deleteAction' => null, 'confirm' => 'Hapus berkas ini?', 'deleteDisabled' => false, 'deleteTitle' => 'Hapus berkas ini'])

<div {{ $attributes->merge(['class' => 'flex items-center gap-2.5 px-3 py-2']) }}>
    <x-icon name="paperclip" class="h-4 w-4 shrink-0 text-muted" />

    <span class="min-w-0 flex-1">
        <a href="{{ $url }}" download class="block truncate text-sm font-semibold text-info underline-offset-2 hover:underline">{{ $name }}</a>
        @if ($caption)
            <span class="block text-xs text-muted">{{ $caption }}</span>
        @endif
    </span>

    {{ $slot }}

    @if ($size)
        <span class="shrink-0 text-xs text-muted">{{ $size }}</span>
    @endif

    <a href="{{ $url }}" download class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-line-strong bg-white text-ink transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50"
       title="Unduh {{ $name }}" aria-label="Unduh {{ $name }}">
        <x-icon name="download" class="h-4 w-4" />
    </a>

    @if ($deleteAction)
        <form method="POST" action="{{ $deleteAction }}" data-confirm="{{ $confirm }}">
            @csrf
            @method('DELETE')
            <button type="submit" @disabled($deleteDisabled) class="flex h-8 w-8 items-center justify-center rounded-md text-muted transition hover:bg-sand hover:text-bad focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent disabled:hover:text-muted"
                    title="{{ $deleteTitle }}" aria-label="Hapus {{ $name }}">
                <x-icon name="trash" class="h-4 w-4" />
            </button>
        </form>
    @endif
</div>
