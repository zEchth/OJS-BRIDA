{{-- components/wizard-stepper.blade.php
     Props : current (0-5, langkah aktif), journal (opsional, ditampilkan di bawah stepper)
     Langkah sebelum current = selesai (centang), current = emas bernomor, sesudahnya abu. --}}
@props(['current' => 0, 'journal' => null])

@php
    $steps = ['Pilih Jurnal', 'Persyaratan', 'Upload Submission', 'Masukkan Metadata', 'Konfirmasi', 'Selanjutnya'];
@endphp

<nav class="mb-6" aria-label="Langkah Kirim Naskah">
    <ol class="flex items-start">
        @foreach ($steps as $index => $label)
            @php
                $done   = $index < $current;
                $active = $index === $current;
            @endphp
            <li class="flex flex-1 flex-col items-center text-center {{ $loop->last ? 'flex-none' : '' }} relative" @if ($active) aria-current="step" @endif>
                @unless ($loop->last)
                    <span class="absolute left-1/2 top-4 -z-0 h-0.5 w-full {{ $done ? 'bg-gold' : 'bg-line' }}" aria-hidden="true"></span>
                @endunless
                <span class="relative z-10 flex h-8 w-8 items-center justify-center rounded-full text-sm font-bold {{ $done ? 'bg-gold text-white' : ($active ? 'bg-gold text-white ring-4 ring-gold/25' : 'bg-line text-muted') }}">
                    @if ($done)
                        <x-icon name="check" class="h-4 w-4" />
                    @else
                        {{ $index }}
                    @endif
                </span>
                <span class="mt-2 hidden px-1 text-xs font-semibold sm:block {{ $active ? 'text-ink' : 'text-muted' }}">{{ $label }}</span>
            </li>
        @endforeach
    </ol>

    @if ($journal)
        <p class="mt-4 text-center text-sm text-ink/70">Jurnal: <span class="font-semibold text-ink">{{ $journal->name }}</span></p>
    @endif
</nav>
