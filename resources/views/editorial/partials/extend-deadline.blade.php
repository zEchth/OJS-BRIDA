{{-- editorial/partials/extend-deadline.blade.php -- Tombol dan modal "Perpanjang tenggat". Param: $target (review | revision | copyediting | production), $current (tenggat saat ini), $label, $review (opsional) --}}
@can('extendDeadline', $submission)
    @php
        $key  = $target.($review->id ?? '');
        $mine = old('target') === $target && (string) old('review_id') === (string) ($review->id ?? '');
        $min  = \Illuminate\Support\Carbon::parse($current)->addDay()->format('Y-m-d');
    @endphp
    <span x-data="{ open: {{ $mine && $errors->any() ? 'true' : 'false' }} }" x-on:keydown.escape.window="open = false">
        <x-button type="button" variant="outline" size="xs" x-on:click="open = true">Perpanjang</x-button>

        <x-form-modal model="open" title="Perpanjang tenggat {{ $label }}"
                      :action="route('journal.editorial.deadlines.extend', [$journal, $submission])" submit="Perpanjang">
            <input type="hidden" name="target" value="{{ $target }}">
            @if ($review ?? null)
                <input type="hidden" name="review_id" value="{{ $review->id }}">
            @endif
            <p class="text-left text-sm text-ink-soft">Tenggat saat ini: <strong>{{ \App\Support\Wita::date($current) }}</strong></p>
            <x-input size="compact" type="date" name="new_due_date" label="Tanggal baru" required :min="$min" :value="$mine ? old('new_due_date') : null" />
            <x-textarea size="compact" name="reason" label="Alasan" required rows="3" maxlength="1000" hint="Alasan hanya terlihat staf editorial, tidak dikirim ke penerima." :value="$mine ? old('reason') : null" />
        </x-form-modal>
    </span>
@endcan
