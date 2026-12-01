{{-- editorial/partials/forward-supplementary.blade.php -- Pilihan berkas pendukung yang diteruskan ke reviewer
     (bawaan tidak ada yang dicentang), dalam kotak bergaris
     tersendiri agar tidak tercampur dengan centang pemeriksaan identitas. Param: $supplements, $disabledWhen (opsional, ekspresi Alpine) --}}
@php $chosen = array_map('intval', (array) old('forward_supplementary_ids', [])); @endphp
<div role="group" aria-labelledby="forward-supplementary-title" class="space-y-2 rounded-lg border border-line-strong p-3">
    <h3 id="forward-supplementary-title" class="text-sm font-semibold text-ink">Berkas pendukung untuk reviewer (opsional)</h3>
    <p class="text-xs text-muted">Berkas yang tidak dicentang tetap tersembunyi. Reviewer melihatnya dengan nama netral, tetapi isinya tidak diubah.</p>
    @foreach ($supplements as $file)
        <div>
            @if (isset($disabledWhen))
                <x-checkbox name="forward_supplementary_ids[]" :value="$file->id" :checked="in_array($file->id, $chosen, true)" :label="$file->file_name" x-bind:disabled="{{ $disabledWhen }}" />
            @else
                <x-checkbox name="forward_supplementary_ids[]" :value="$file->id" :checked="in_array($file->id, $chosen, true)" :label="$file->file_name" />
            @endif
        </div>
    @endforeach
    @if ($errors->has('forward_supplementary_ids') || $errors->has('forward_supplementary_ids.*'))
        <p class="text-xs font-medium text-bad">{{ $errors->first('forward_supplementary_ids') ?: $errors->first('forward_supplementary_ids.*') }}</p>
    @endif
</div>
