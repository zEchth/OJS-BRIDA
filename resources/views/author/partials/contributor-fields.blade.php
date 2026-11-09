{{-- Kolom form penulis. Props: contributor (null = baru), countries, prefix (pembeda id agar tidak kembar).
     Pesan error hanya ditampilkan pada form yang sedang diubah/ditambah (old('editing_id') / form baru). --}}
@php
    $isThis = $contributor ? (string) old('editing_id') === (string) $contributor->id : old('editing_id') === null;
    $value  = fn (string $field) => $isThis ? old($field, $contributor?->{$field}) : $contributor?->{$field};
    $err    = fn (string $field) => $isThis ? $errors->first($field) : null;
    $input  = 'block w-full rounded-md border bg-white px-3 py-2 text-sm text-ink shadow-xs focus:border-gold focus:outline-none focus:ring-4 focus:ring-gold/20';
@endphp

<div class="grid gap-4 md:grid-cols-2">
    @foreach ([['author_name', 'Nama penulis', 'text', true], ['email', 'Email', 'email', true], ['affiliation', 'Afiliasi', 'text', false], ['orcid', 'ORCID', 'text', false]] as [$field, $label, $type, $required])
        <div>
            <label for="{{ $prefix }}-{{ $field }}" class="mb-1.5 block text-sm font-semibold text-ink">{{ $label }} @if ($required)<span class="text-bad">*</span>@endif</label>
            <input id="{{ $prefix }}-{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ $value($field) }}" @if ($required) required @endif
                   @if ($field === 'orcid') placeholder="0000-0000-0000-0000" @endif
                   class="{{ $input }} {{ $err($field) ? 'border-bad' : 'border-control' }}">
            @if ($err($field)) <p class="mt-1 text-xs font-medium text-bad">{{ $err($field) }}</p> @endif
        </div>
    @endforeach

    <div>
        <label for="{{ $prefix }}-country" class="mb-1.5 block text-sm font-semibold text-ink">Negara</label>
        <select id="{{ $prefix }}-country" name="country" class="{{ $input }} {{ $err('country') ? 'border-bad' : 'border-control' }}">
            <option value="">Pilih negara</option>
            @foreach ($countries as $code => $name)
                <option value="{{ $code }}" @selected($value('country') === $code)>{{ $name }}</option>
            @endforeach
        </select>
        @if ($err('country')) <p class="mt-1 text-xs font-medium text-bad">{{ $err('country') }}</p> @endif
    </div>

    <div class="md:col-span-2">
        <label for="{{ $prefix }}-bio" class="mb-1.5 block text-sm font-semibold text-ink">Biografi singkat</label>
        <textarea id="{{ $prefix }}-bio" name="bio" rows="3" maxlength="2000" placeholder="Jabatan, bidang keahlian, dan karya utama. Tampil di tab Biografi penulis pada halaman artikel."
                  class="{{ $input }} {{ $err('bio') ? 'border-bad' : 'border-control' }}">{{ $value('bio') }}</textarea>
        @if ($err('bio')) <p class="mt-1 text-xs font-medium text-bad">{{ $err('bio') }}</p> @endif
    </div>
</div>
