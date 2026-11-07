{{-- editorial/crossref-xml.blade.php -- Pratinjau XML deposit Crossref satu artikel (tidak dikirim ke mana pun). --}}
<x-layouts.app title="XML Crossref" heading="XML Crossref">
    <x-slot:actions>
        <x-button variant="outline" size="sm" :href="route('journal.editorial.submissions.show', [$journal, $submission])">&larr; Kembali ke naskah</x-button>
    </x-slot:actions>

    <x-panel title="{{ $submission->display_id }} · {{ $submission->display_title }}" icon="file-text" subtitle="Ini isi yang dikirim ke Crossref saat edisi terbit. Halaman ini hanya pratinjau dan tidak mengirim apa pun.">
        <pre class="max-h-[32rem] overflow-auto px-3 py-2.5 text-[11px] leading-relaxed text-ink" tabindex="0">{{ $xml }}</pre>
        <div class="border-t border-line bg-sand/40 px-3 py-2">
            <x-button variant="gold" size="sm" :href="route('journal.editorial.production.crossref-xml', [$journal, $submission, 'unduh' => 1])">Unduh .xml</x-button>
        </div>
    </x-panel>
</x-layouts.app>
