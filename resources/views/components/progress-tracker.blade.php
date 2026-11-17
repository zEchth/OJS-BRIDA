{{-- components/progress-tracker.blade.php
     Pelacak progres naskah di bagian atas halaman detail. Tahap yang ditinggalkan karena alur mundur
     (mis. review ulang) digambar pudar, dengan panah putus-putus dan tanda kembali di bawahnya.
     Props: submission --}}
@props(['submission'])

@php
    $progress = \App\Support\SubmissionProgress::for($submission);
    $stages   = $progress['stages'];
    $current  = $progress['current'];
    $furthest = $progress['rollbackFrom'];
    $count    = count($stages);
@endphp

<section {{ $attributes->merge(['class' => 'border-b border-line-strong pb-3']) }} aria-label="Progres naskah">
    @if ($progress['terminal'])
        <div class="mb-2 flex justify-end">
            <x-badge :tone="$progress['terminal']['tone']">Berakhir: {{ $progress['terminal']['label'] }}</x-badge>
        </div>
    @endif

    <div class="overflow-x-auto pb-1">
        <ol class="grid min-w-[32rem]" style="grid-template-columns: repeat({{ $count }}, minmax(0, 1fr))">
            @foreach ($stages as $i => $stage)
                @php
                    $state = $stage['state'];
                    // Penghubung dari tahap sebelumnya ke tahap ini
                    $link = match (true) {
                        $furthest !== null && $i > $current && $i <= $furthest => 'dotted',
                        $i <= $current && $state !== 'upcoming' => 'solid',
                        default => 'future',
                    };
                    // Penghubung ke tahap berikutnya
                    $next = $i + 1;
                    $linkNext = match (true) {
                        $next >= $count => null,
                        $furthest !== null && $next > $current && $next <= $furthest => 'dotted',
                        $next <= $current => 'solid',
                        default => 'future',
                    };
                    $lineClass = fn (?string $kind) => match ($kind) {
                        'solid'  => 'border-t-2 border-navy',
                        'dotted' => 'border-t-2 border-dotted border-navy/45',
                        default  => 'border-t-2 border-line-strong',
                    };
                    $circle = match ($state) {
                        'done'      => 'bg-navy text-white',
                        'current'   => 'bg-gold text-ink ring-2 ring-gold/25',
                        'abandoned' => 'border-2 border-dashed border-navy/45 bg-navy/10 text-navy/55',
                        'stopped'   => 'bg-bad text-white ring-2 ring-bad/20',
                        default     => 'border-2 border-line-strong bg-white text-muted',
                    };
                    $labelClass = match ($state) {
                        'current', 'stopped' => 'font-bold text-ink',
                        'done'               => 'font-semibold text-ink',
                        'abandoned'          => 'font-semibold text-ink/45',
                        default              => 'font-medium text-muted',
                    };
                @endphp
                <li class="relative flex flex-col items-center px-1 text-center" @if ($state === 'current') aria-current="step" @endif>
                    @if ($i > 0)
                        <span class="absolute left-0 right-1/2 top-[0.6875rem] mr-[12px] {{ $lineClass($link) }}" aria-hidden="true"></span>
                    @endif
                    @if ($linkNext)
                        <span class="absolute left-1/2 right-0 top-[0.6875rem] ml-[0.75rem] {{ $lineClass($linkNext) }}" aria-hidden="true"></span>
                    @endif

                    <span class="relative z-10 flex h-6 w-6 items-center justify-center rounded-full {{ $circle }}">
                        <x-icon :name="$state === 'done' ? 'check' : $stage['icon']" class="h-3 w-3" />
                    </span>
                    <span class="mt-1 text-[0.6875rem] {{ $labelClass }}">{{ $stage['label'] }}</span>
                    @if ($stage['note'])
                        <span class="text-[0.625rem] font-semibold text-gold-dark">{{ $stage['note'] }}</span>
                    @elseif ($state === 'abandoned')
                        <span class="text-[0.625rem] text-muted">dilewati</span>
                    @endif
                </li>
            @endforeach

            @if ($furthest !== null)
                @php $span = $furthest - $current + 1; @endphp
                <li class="mt-1 list-none" style="grid-column: {{ $current + 1 }} / span {{ $span }}">
                    <div class="h-3 rounded-b-lg border-x-2 border-b-2 border-dotted border-navy/45" style="margin-inline: calc(50% / {{ $span }})"></div>
                    <p class="mt-1 flex items-center justify-center gap-1.5 text-center text-[0.625rem] font-semibold text-navy/70">
                        <x-icon name="refresh-cw" class="h-3 w-3 shrink-0" /> {{ $progress['rollbackLabel'] }}
                    </p>
                </li>
            @endif
        </ol>
    </div>
</section>
