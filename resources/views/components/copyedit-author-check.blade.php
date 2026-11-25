{{-- components/copyedit-author-check.blade.php
     Bagian "Pemeriksaan author" copyediting, berpola sama dengan Pemeriksaan author di tab Produksi:
     ringkasan Dikirim · Jawaban author · Dijawab, lalu catatan Copy Editor dan komentar author berurutan waktu.
     Tampil hanya setelah hasil sunting dikirim ke author. Dipakai di tab Copyediting (Section Editor/EIC),
     halaman tugas Copy Editor, dan detail naskah author.
     Props: copyediting (App\Models\Copyediting), author-name (nama author naskah). --}}
@props(['copyediting', 'authorName'])

@php
    $label    = 'text-xs font-semibold uppercase tracking-wide text-muted';
    $answered = $copyediting->author_response !== null;
    $approved = $copyediting->author_response === \App\Models\Copyediting::RESPONSE_APPROVED;
@endphp

@if ($copyediting->sent_to_author_at)
    <div {{ $attributes }}>
        <h3 class="text-sm font-bold text-ink">Pemeriksaan author</h3>
        <dl class="mt-2 grid divide-y divide-line overflow-hidden rounded-lg border border-line-strong bg-white text-sm sm:grid-cols-3 sm:divide-x sm:divide-y-0">
            <div class="px-3 py-2"><dt class="{{ $label }}">Dikirim ke author</dt><dd class="text-ink-soft">{{ \App\Support\Wita::format($copyediting->sent_to_author_at) }}</dd></div>
            <div class="px-3 py-2">
                <dt class="{{ $label }}">Jawaban author</dt>
                <dd>
                    @if (! $answered)
                        <x-badge tone="warn">Menunggu author</x-badge>
                    @elseif ($approved)
                        <x-badge tone="ok">Disetujui</x-badge>
                    @else
                        <x-badge :tone="$copyediting->revision_sent_at ? 'ok' : 'bad'">{{ $copyediting->revision_sent_at ? 'Perbaikan dikirim' : 'Perbaikan diminta' }}</x-badge>
                    @endif
                </dd>
            </div>
            <div class="px-3 py-2"><dt class="{{ $label }}">Dijawab</dt><dd class="text-ink-soft">{{ $copyediting->author_responded_at ? \App\Support\Wita::format($copyediting->author_responded_at) : '-' }}</dd></div>
        </dl>

        @if ($copyediting->copyeditor_notes)
            <x-comment-card class="mt-2" :name="$copyediting->copyeditor?->name ?? 'Copy Editor'" role="Copy Editor" :at="\App\Support\Wita::format($copyediting->sent_to_author_at)">{{ $copyediting->copyeditor_notes }}</x-comment-card>
        @endif

        @if ($answered)
            <x-comment-card class="mt-2" :name="$authorName" role="Author" :at="\App\Support\Wita::format($copyediting->author_responded_at)"><span class="block font-semibold {{ $approved ? 'text-ok' : 'text-warn' }}">{{ $approved ? 'Menyetujui hasil sunting' : 'Meminta perbaikan' }}</span>@if ($copyediting->author_response_notes){{ $copyediting->author_response_notes }}@endif</x-comment-card>
        @endif
    </div>
@endif
