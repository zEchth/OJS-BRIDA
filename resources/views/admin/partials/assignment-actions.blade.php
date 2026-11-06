@php $a = $assignment; @endphp

<div class="flex flex-wrap items-center justify-end gap-3 text-xs font-semibold">
    @if ($a->status === 'pending')
        <form method="POST" action="{{ route('admin.assignments.approve', $a) }}">
            @csrf
            <button type="submit" class="text-ok hover:underline">Setujui</button>
        </form>
        <form method="POST" action="{{ route('admin.assignments.reject', $a) }}" onsubmit="return confirm('Tolak permintaan peran ini?')">
            @csrf
            <button type="submit" class="text-bad hover:underline">Tolak</button>
        </form>
    @else
        <form method="POST" action="{{ route('admin.assignments.toggle', $a) }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="text-gold hover:text-gold-dark">{{ $a->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
        </form>
        <form method="POST" action="{{ route('admin.assignments.destroy', $a) }}" onsubmit="return confirm('Hapus peran ini?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-bad hover:underline">Hapus</button>
        </form>
    @endif
</div>