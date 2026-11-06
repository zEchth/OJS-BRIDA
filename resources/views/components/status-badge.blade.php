@props(['status'])

@php $enum = \App\Enums\SubmissionStatus::tryFrom((string) $status); @endphp

<x-badge :tone="$enum?->tone() ?? 'neutral'">{{ $enum?->label() ?? $status }}</x-badge>