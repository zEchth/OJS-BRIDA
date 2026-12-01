{{-- components/no-replacement-editor.blade.php
     Pengganti tombol "Ganti" bila tidak ada Section Editor yang bisa menggantikan (SectionEditorReassigner::candidates):
     ikon tanda seru yang saat ditekan membuka penjelasan (popover bawaan browser, jadi tidak terpotong tabel atau kartu;
     tertutup dengan Esc, klik di luar, atau menekan ikon lagi).
     Tautan pengaturan hanya untuk yang boleh membuka Kelola Jurnal; yang lain (EIC) diarahkan ke Admin Jurnal.
     Props : journal, submission. --}}
@props(['journal', 'submission'])

@php
    $canManage = auth()->user()->hasAnyRole([\App\Enums\RoleSlug::JournalAdmin, \App\Enums\RoleSlug::SystemAdmin], $journal);
    $link = 'font-semibold text-gold-dark underline underline-offset-2';
    $id = 'tanpa-pengganti-'.$submission->id;
@endphp

<span {{ $attributes->class('inline-flex') }} x-data="anchoredPopover">
    <button type="button" x-ref="trigger" popovertarget="{{ $id }}" title="Belum ada pengganti" aria-label="Belum ada pengganti Section Editor, lihat penjelasan"
            class="inline-flex h-8 w-8 pointer-coarse:h-11 pointer-coarse:w-11 items-center justify-center rounded-full text-warn transition hover:bg-warn-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-warn/50">
        <x-icon name="circle-alert" class="h-5 w-5" />
    </button>

    <div id="{{ $id }}" popover x-ref="panel" x-on:toggle="place()" x-on:scroll.window.capture.passive="place()" x-on:resize.window="place()"
         class="fixed inset-auto m-0 w-72 max-w-[calc(100vw-1rem)] rounded-lg border border-line-strong bg-white p-3 text-left text-xs font-normal text-muted shadow-pop">
        <p><span class="font-semibold text-ink-soft">Belum ada pengganti.</span> Perlu Section Editor aktif lain di seksi {{ $submission->section->name }} yang bukan penulis atau reviewer naskah ini.</p>
        @if ($canManage)
            <p class="mt-1.5">Beri perannya di <a href="{{ route('journal.manage.members.index', $journal) }}" class="{{ $link }}">Pengguna &amp; Peran</a>, lalu pilih untuk seksi ini di <a href="{{ route('journal.manage.structure', $journal) }}" class="{{ $link }}">Seksi &amp; Jenis Naskah</a>.</p>
        @else
            <p class="mt-1.5">Minta Admin Jurnal memberi perannya dan memilihnya untuk seksi ini di menu Pengiriman Naskah, tab Seksi &amp; Jenis Naskah.</p>
        @endif
    </div>
</span>
