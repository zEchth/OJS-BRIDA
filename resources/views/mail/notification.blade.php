<x-mail::message>
# Halo, {{ $recipient }}!

**{{ $title }}**

{{ $body }}

@if ($url)
<x-mail::button :url="$url">
Buka di OJS BRIDA
</x-mail::button>
@endif

Salam,<br>
Tim OJS BRIDA
</x-mail::message>
