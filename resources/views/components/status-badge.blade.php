{{-- components/status-badge.blade.php --}}
@props(['status'])

@php $enum = \App\Enums\SubmissionStatus::tryFrom((string) $status); @endphp

<x-badge :tone="$enum?->tone() ?? 'neutral'" {{ $attributes }}>{{ $enum?->label() ?? $status }}</x-badge>
