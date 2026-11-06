{{-- components/submission-id.blade.php  ->  <x-submission-id :id="$row->id" /> menampilkan BR-123 --}}
@props(['id'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-md bg-sand px-2 py-1 text-xs font-bold tabular-nums text-ink ring-1 ring-inset ring-line']) }}>BR-{{ $id }}</span>
