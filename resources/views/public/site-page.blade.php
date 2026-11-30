<x-layouts.public :title="$title">
    <div class="mx-auto max-w-6xl px-page py-10">
        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ $title }}</h1>
        <div class="mt-2 h-1 w-14 rounded-full bg-maroon" aria-hidden="true"></div>
        @if ($since)
            <p class="mt-3 text-sm text-muted">Berlaku sejak {{ \App\Support\Wita::date($since, 'j F Y') }}</p>
        @endif

        @if (filled($html))
            {{-- $html sudah dibersihkan oleh RichText, aman ditampilkan --}}
            <div class="rich-content mt-8">{!! $html !!}</div>
        @else
            <p class="mt-8 rounded-lg border border-dashed border-line-strong px-4 py-10 text-center text-sm text-muted">Halaman ini belum diisi.</p>
        @endif

        @if ($journals !== null)
            <section class="mt-12" aria-labelledby="daftar-akreditasi" data-reveal>
                <h2 id="daftar-akreditasi" class="text-lg font-bold tracking-tight text-ink">Jurnal Terakreditasi</h2>

                @if ($journals->isEmpty())
                    <p class="mt-4 rounded-lg border border-dashed border-line-strong px-4 py-10 text-center text-sm text-muted">Belum ada jurnal dengan peringkat akreditasi.</p>
                @else
                    <div class="mt-4 overflow-x-auto rounded-xl border border-line-strong bg-white">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-sand eyebrow font-bold text-ink-soft">
                                <tr>
                                    <th scope="col" class="px-5 py-3">Jurnal</th>
                                    <th scope="col" class="px-5 py-3">Akreditasi</th>
                                    <th scope="col" class="px-5 py-3">ISSN</th>
                                    <th scope="col" class="px-5 py-3">e-ISSN</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($journals as $journal)
                                    <tr class="hover:bg-cream/60">
                                        <td class="px-5 py-4">
                                            <a href="{{ route('journal.home', $journal) }}" class="font-semibold text-ink underline decoration-maroon/40 decoration-2 underline-offset-4 hover:text-maroon">{{ $journal->name }}</a>
                                        </td>
                                        <td class="px-5 py-4">
                                            @php $accreditation = $journal->currentAccreditation; @endphp
                                            @if ($accreditation->sinta_url)
                                                <a href="{{ $accreditation->sinta_url }}" target="_blank" rel="noopener noreferrer" title="Verifikasi di SINTA"><x-badge tone="warn">{{ $accreditation->label }}</x-badge></a>
                                            @else
                                                <x-badge tone="warn">{{ $accreditation->label }}</x-badge>
                                            @endif
                                            @if ($accreditation->valid_until)
                                                <p class="mt-1 text-xs text-muted">Berlaku s.d. {{ $accreditation->valid_until->translatedFormat('j F Y') }}</p>
                                            @endif
                                        </td>
                                        <td class="px-5 py-4 text-ink-soft">{{ $journal->issn ?: '—' }}</td>
                                        <td class="px-5 py-4 text-ink-soft">{{ $journal->eissn ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
    </div>
</x-layouts.public>
