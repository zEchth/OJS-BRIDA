{{-- Props: assignment, reopenPanel (opsional: id jurnal yang panel stafnya dibuka lagi sesudah aksi),
     lockReason (opsional: alasan peran ini tidak boleh dinonaktifkan/dihapus, mis. peran Admin Sistem sendiri; tombol tampil nonaktif tanpa form) --}}
@php $a = $assignment; @endphp

{{-- Tanpa flex-wrap: tombol aksi selalu sebaris, juga saat kolom tabel menyempit karena nama jurnal panjang --}}
<div class="flex items-center justify-end gap-2 whitespace-nowrap text-xs font-semibold">
    @if ($a->status === 'pending')
        <form method="POST" action="{{ route('admin.assignments.approve', $a) }}">
            @csrf
            @isset($reopenPanel)<input type="hidden" name="staff_panel" value="{{ $reopenPanel }}">@endisset
            <button type="submit" class="text-ok hover:underline">Setujui</button>
        </form>
        <form method="POST" action="{{ route('admin.assignments.reject', $a) }}" data-confirm="Tolak permintaan peran ini?">
            @csrf
            @isset($reopenPanel)<input type="hidden" name="staff_panel" value="{{ $reopenPanel }}">@endisset
            <button type="submit" class="text-bad hover:underline">Tolak</button>
        </form>
    @elseif ($lockReason ?? null)
        {{-- Pembungkus membawa title karena tombol nonaktif tidak menerima hover --}}
        <span class="inline-flex" title="{{ $lockReason }}">
            <x-button variant="outline" size="icon" disabled aria-label="Nonaktifkan peran (tidak tersedia: {{ $lockReason }})">
                <x-icon name="ban" class="h-4 w-4 text-muted" />
            </x-button>
        </span>
        <span class="inline-flex" title="{{ $lockReason }}">
            <x-button variant="outline" size="icon" disabled aria-label="Hapus peran (tidak tersedia: {{ $lockReason }})">
                <x-icon name="trash" class="h-4 w-4 text-muted" />
            </x-button>
        </span>
    @else
        @php $isActive = $a->status === 'active'; @endphp
        <form method="POST" action="{{ route('admin.assignments.toggle', $a) }}"
              @if ($isActive) data-confirm="Nonaktifkan peran ini? Pengguna tidak bisa memakai peran ini sampai diaktifkan lagi." data-confirm-tone="gold" @endif>
            @csrf
            @isset($reopenPanel)<input type="hidden" name="staff_panel" value="{{ $reopenPanel }}">@endisset
            @method('PATCH')
            <x-button type="submit" variant="outline" size="icon" :spin="false" :title="$isActive ? 'Nonaktifkan peran' : 'Aktifkan peran'" :aria-label="$isActive ? 'Nonaktifkan peran' : 'Aktifkan peran'">
                <x-icon :name="$isActive ? 'ban' : 'check-circle'" class="h-4 w-4 {{ $isActive ? 'text-warn' : 'text-ok' }}" />
            </x-button>
        </form>
        <form method="POST" action="{{ route('admin.assignments.destroy', $a) }}" data-confirm="Hapus peran ini?">
            @csrf
            @isset($reopenPanel)<input type="hidden" name="staff_panel" value="{{ $reopenPanel }}">@endisset
            @method('DELETE')
            <x-button type="submit" variant="outline" size="icon" :spin="false" title="Hapus peran" aria-label="Hapus peran">
                <x-icon name="trash" class="h-4 w-4 text-bad" />
            </x-button>
        </form>
    @endif
</div>