{{-- components/no-replacement-editor.blade.php
     Pengganti tombol "Ganti" bila tidak ada Section Editor yang bisa menggantikan (SectionEditorReassigner::candidates).
     Tautan pengaturan hanya untuk yang boleh membuka Kelola Jurnal; yang lain (EIC) diarahkan ke Admin Jurnal.
     Props : journal, submission. --}}
@props(['journal', 'submission'])

@php
    $canManage = auth()->user()->hasAnyRole([\App\Enums\RoleSlug::JournalAdmin, \App\Enums\RoleSlug::SystemAdmin], $journal);
    $link = 'font-semibold text-gold-dark underline underline-offset-2';
@endphp

<div {{ $attributes->class('text-xs text-muted') }}>
    <p><span class="font-semibold text-ink-soft">Belum ada pengganti.</span> Perlu Section Editor aktif lain di seksi {{ $submission->section->name }} yang bukan penulis atau reviewer naskah ini.</p>
    @if ($canManage)
        <p class="mt-1">Beri perannya di <a href="{{ route('journal.manage.members.index', $journal) }}" class="{{ $link }}">Pengguna &amp; Peran</a>, lalu pilih untuk seksi ini di <a href="{{ route('journal.manage.structure', $journal) }}" class="{{ $link }}">Seksi &amp; Jenis Naskah</a>.</p>
    @else
        <p class="mt-1">Minta Admin Jurnal memberi perannya dan memilihnya untuk seksi ini di Seksi &amp; Jenis Naskah.</p>
    @endif
</div>
