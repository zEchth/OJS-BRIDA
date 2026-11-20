{{-- author/wizard-confirm.blade.php
     Langkah 4: Konfirmasi. Badge "Siap dikirim" hanya bila SubmissionSubmitter tidak menemukan penghalang. --}}
@php
    $ready      = $blockers === [];
    $manuscript = $submission->files->firstWhere('file_type', \App\Models\SubmissionFile::TYPE_MANUSCRIPT);
    $supplementary = $submission->files->where('file_type', \App\Models\SubmissionFile::TYPE_SUPPLEMENTARY);
    $row = 'grid gap-1 px-5 py-3 text-sm sm:grid-cols-4';
@endphp

<x-layouts.app title="Kirim Naskah" heading="Kirim Naskah">
    <x-wizard-stepper :current="4" :journal="$journal" />

    <x-panel :title="$ready ? 'Naskah Anda siap dikirim' : 'Naskah belum siap dikirim'"
             :subtitle="$ready ? 'Periksa ringkasan di bawah, lalu tekan Finish Submission. Setelah dikirim, naskah tidak dapat diubah.' : 'Lengkapi hal berikut sebelum mengirim.'">
        <x-slot:actions>
            @if ($ready) <x-badge tone="ok">Siap dikirim</x-badge> @else <x-badge tone="warn">Belum lengkap</x-badge> @endif
        </x-slot:actions>

        @if (! $ready)
            <ul class="divide-y divide-line">
                @foreach ($blockers as $blocker)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                        <span class="text-ink">{{ $blocker['message'] }}</span>
                        <a href="{{ route($blocker['step'], $submission) }}" class="text-xs font-semibold text-gold-dark hover:underline">Perbaiki</a>
                    </li>
                @endforeach
            </ul>
        @endif

        @error('submit')
            <p class="border-t border-line bg-bad/5 px-5 py-3 text-xs font-medium text-bad">{{ $message }}</p>
        @enderror
    </x-panel>

    <x-panel class="mt-stack" title="Jurnal dan klasifikasi">
        <dl class="divide-y divide-line">
            <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Jurnal</dt><dd class="sm:col-span-3">{{ $journal->name }}</dd></div>
            <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Seksi</dt><dd class="sm:col-span-3">{{ $submission->section->name }}</dd></div>
            <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Jenis naskah</dt><dd class="sm:col-span-3">{{ $submission->manuscriptType->name }}</dd></div>
        </dl>
    </x-panel>

    <x-panel class="mt-stack" title="Metadata">
        <dl class="divide-y divide-line">
            <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Judul</dt><dd class="sm:col-span-3 font-semibold">{{ trim($submission->prefix.' '.$submission->title) ?: '-' }}</dd></div>
            @if ($submission->subtitle)
                <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Subjudul</dt><dd class="sm:col-span-3">{{ $submission->subtitle }}</dd></div>
            @endif
            <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Abstrak</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $submission->abstract ?: '-' }}</dd></div>
            <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Kata kunci</dt><dd class="sm:col-span-3">{{ implode(', ', $submission->keywords ?? []) ?: '-' }}</dd></div>
            @if ($submission->comments_for_editor)
                <div class="{{ $row }}"><dt class="font-semibold text-ink-soft">Komentar untuk editor</dt><dd class="whitespace-pre-line sm:col-span-3">{{ $submission->comments_for_editor }}</dd></div>
            @endif
        </dl>
        <div class="border-t border-line px-5 py-3 text-right"><a href="{{ route('wizard.metadata', $submission) }}" class="text-xs font-semibold text-gold-dark hover:underline">Ubah metadata</a></div>
    </x-panel>

    <x-panel class="mt-stack" title="Penulis">
        <ol class="divide-y divide-line">
            @foreach ($submission->contributors as $contributor)
                <li class="px-5 py-3 text-sm">
                    <span class="font-semibold text-ink">{{ $loop->iteration }}. {{ $contributor->author_name }}</span>
                    @if ($contributor->is_corresponding) <x-badge tone="gold">Korespondensi</x-badge> @endif
                    <span class="block text-xs text-muted">{{ collect([$contributor->email, $contributor->affiliation, $countries[$contributor->country] ?? null])->filter()->implode(' · ') }}</span>
                </li>
            @endforeach
        </ol>
    </x-panel>

    <x-panel class="mt-stack" title="Berkas">
        <ul class="divide-y divide-line">
            <li class="px-5 py-3 text-sm"><span class="font-semibold text-ink-soft">Naskah utama:</span> {{ $manuscript?->file_name ?? '-' }}</li>
            @forelse ($supplementary as $file)
                <li class="px-5 py-3 text-sm"><span class="font-semibold text-ink-soft">Pendukung:</span> {{ $file->file_name }}</li>
            @empty
                <li class="px-5 py-3 text-sm text-muted">Tidak ada berkas pendukung.</li>
            @endforelse
        </ul>
    </x-panel>

    <x-panel class="mt-stack" title="Persyaratan yang disetujui">
        @php $agreed = $submission->requirements_snapshot ?? []; @endphp
        @if ($submission->requirements_agreed_at && count($agreed) > 0)
            <ul class="list-disc space-y-1 py-4 pl-10 pr-5 text-sm text-ink">
                @foreach ($agreed as $item) <li>{{ $item['content'] }}</li> @endforeach
            </ul>
            <p class="border-t border-line px-5 py-3 text-sm text-muted">Disetujui {{ \App\Support\Wita::format($submission->requirements_agreed_at) }}.</p>
        @elseif ($submission->requirements_agreed_at)
            <p class="px-5 py-4 text-sm text-muted">Jurnal ini tidak memiliki persyaratan tambahan.</p>
        @else
            <p class="px-5 py-4 text-sm text-muted">Belum disetujui.</p>
        @endif
    </x-panel>

    <form method="POST" action="{{ route('wizard.submit', $submission) }}" class="mt-6 flex items-center justify-between"
          data-confirm="Kirim naskah ini sekarang? Setelah dikirim, naskah tidak dapat diubah." data-confirm-title="Kirim naskah" data-confirm-ok="Ya, kirim naskah" data-confirm-tone="gold">
        @csrf
        <x-button variant="outline" :href="route('wizard.metadata', $submission)">Back</x-button>
        <x-button type="submit" variant="gold" :disabled="! $ready">Finish Submission</x-button>
    </form>
</x-layouts.app>
