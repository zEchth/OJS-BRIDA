<x-layouts.public :title="$journal->name">
    <section class="mx-auto max-w-4xl px-6 py-12">
        <p class="text-sm text-muted">
            <a href="{{ route('home') }}" class="hover:text-ink">&larr; Semua jurnal</a>
        </p>

        <h1 class="mt-4 text-3xl font-bold tracking-tight text-ink">{{ $journal->name }}</h1>

        @if ($journal->accreditation)
            <div class="mt-3"><x-badge tone="warn">{{ $journal->accreditation }}</x-badge></div>
        @endif

        <p class="mt-5 text-sm leading-relaxed text-ink/80">{{ $journal->description }}</p>
        <p class="mt-4 text-sm text-muted">Kontak: {{ $journal->contact_email }}</p>

        <div id="terbitan-terbaru" class="mt-10 rounded-xl border border-line bg-white p-6 text-sm text-muted">
            Halaman jurnal lengkap (Rilisan Terbaru, Tim Editorial, Quick Menu) dibangun di Fase 8.
        </div>
    </section>
</x-layouts.public>