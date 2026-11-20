{{-- author/wizard-done.blade.php
     Langkah 5: Selanjutnya. Layar sukses setelah naskah terkirim. --}}
@php
    $hasList = \Illuminate\Support\Facades\Route::has('submissions.index');
@endphp

<x-layouts.app title="Naskah Terkirim" heading="Kirim Naskah">
    <x-wizard-stepper :current="5" :journal="$journal" />

    <x-panel>
        <div class="px-6 py-10 text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-ok/10 text-ok"><x-icon name="check-circle" class="h-7 w-7" /></span>
            <h2 class="mt-4 text-2xl font-bold tracking-tight text-ink">Naskah berhasil dikirim</h2>
            <p class="mt-2 text-sm text-ink-soft">Nomor naskah Anda</p>
            <p class="mt-1 text-3xl font-bold tracking-tight text-navy">{{ $submission->display_id }}</p>
            <p class="mx-auto mt-3 max-w-xl text-sm text-ink-soft">{{ $submission->display_title }}</p>
        </div>

        <div class="border-t border-line px-6 py-6">
            <h3 class="text-base font-bold text-ink">Apa yang terjadi selanjutnya?</h3>
            <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-ink-soft">
                <li>Editor in Chief memeriksa kelengkapan dan kesesuaian naskah dengan jurnal (screening){{ $submission->due_at ? ' paling lambat '.$submission->due_at->translatedFormat('j F Y') : '' }}.</li>
                <li>Naskah yang lolos ditugaskan kepada Section Editor, yang mengundang reviewer.</li>
                <li>Anda akan menerima keputusan setelah proses review selesai. Status naskah dapat dipantau kapan saja di menu Naskah.</li>
            </ol>
            <p class="mt-4 text-xs text-muted">Naskah yang sudah dikirim tidak dapat diubah, tetapi dapat ditarik selama belum diterima.</p>
        </div>

        <div class="flex justify-end border-t border-line px-6 py-4">
            <x-button variant="gold" :href="$hasList ? route('submissions.index') : route('dashboard')">{{ $hasList ? 'Ke Naskah' : 'Ke Dasbor' }}</x-button>
        </div>
    </x-panel>
</x-layouts.app>
