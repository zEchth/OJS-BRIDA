{{-- Diagram alur publikasi jurnal (timeline berlangkah). Props: steps (koleksi PublicationFlowStep). --}}
@props(['steps'])

<ol class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($steps as $step)
        <li style="--i: {{ $loop->index }}"
            class="flow-step relative rounded-xl bg-cream p-4
                   sm:after:absolute sm:after:left-[4.5rem] sm:after:right-[-1rem] sm:after:top-8 sm:after:h-0.5 sm:after:rounded-full sm:after:bg-line-strong
                   last:after:hidden sm:[&:nth-child(2n)]:after:hidden xl:[&:nth-child(2n)]:after:block xl:[&:nth-child(4n)]:after:hidden xl:last:after:hidden">
            <div class="relative flex items-center gap-3">
                <span class="relative flex size-12 shrink-0 items-center justify-center rounded-full text-white shadow-sm {{ $step->colorClass() }}">
                    <x-icon :name="$step->icon" class="h-5 w-5" />
                    <span class="absolute -right-1 -top-1 flex size-5 items-center justify-center rounded-full bg-white text-[11px] font-bold text-ink ring-1 ring-line-strong">{{ $loop->iteration }}</span>
                </span>
                <h3 class="text-base font-bold leading-tight text-ink">{{ $step->title }}</h3>
            </div>
            @if ($step->description)
                <p class="mt-3 text-[13px] leading-relaxed text-ink/80">{{ $step->description }}</p>
            @endif
        </li>
    @endforeach
</ol>
