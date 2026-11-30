{{-- components/layouts/auth.blade.php (login/register: polos, kartu di tengah) --}}
{{-- fit: padding vertikal lebih rapat untuk halaman yang memakai <x-auth-card fit> (kartu setinggi layar) --}}
@props(['title' => null, 'fit' => false])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <x-favicon />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream font-sans text-ink">
    <main class="flex min-h-screen items-center justify-center bg-[radial-gradient(ellipse_80%_50%_at_50%_-10%,var(--color-gold-soft),transparent)] px-4 {{ $fit ? 'py-6' : 'py-12' }}">
        {{-- Satu-satunya gerak masuk di halaman ini: kartu muncul perlahan --}}
        <div class="flex w-full justify-center animate-fade-up motion-reduce:animate-none">
            {{ $slot }}
        </div>
    </main>
</body>
</html>
