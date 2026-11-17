{{-- Diagram alur publikasi jurnal (timeline berlangkah). Props: steps (koleksi PublicationFlowStep). --}}
@props(['steps'])

<ol class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($steps as $step)
        <li style="--i: {{ $loop->index }}"
            class="flow-step rounded-xl bg-cream p-4">
            <div class="relative flex items-center gap-3">
                <span class="relative flex size-7 shrink-0 items-center justify-center rounded-full text-white shadow-sm {{ $step->colorClass() }}">
                    <x-icon :name="$step->icon" class="h-3.5 w-3.5" />
                    <span class="absolute -right-1.5 -top-1.5 flex size-3.5 items-center justify-center rounded-full bg-white text-[0.5625rem] font-bold text-ink ring-1 ring-line-strong">{{ $loop->iteration }}</span>
                </span>
                <h3 class="text-base font-bold leading-tight text-ink">{{ $step->title }}</h3>
            </div>
            @if ($step->description)
                <p class="mt-3 text-[0.8125rem] leading-relaxed text-ink/80">{{ $step->description }}</p>
            @endif
        </li>
    @endforeach
</ol>
