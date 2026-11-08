<x-layouts.app title="Tim Editorial" heading="Atur Jurnal">
    @php
        $iconBtn = 'inline-flex h-8 w-8 pointer-coarse:h-11 pointer-coarse:w-11 items-center justify-center rounded-md border border-line-strong bg-white text-ink/70 transition hover:bg-sand hover:text-ink disabled:opacity-40';
    @endphp

    <x-content-tabs :journal="$journal" active="team" />

    <div class="space-y-6">
        <form method="POST" action="{{ route('journal.manage.team.intro.update', $journal) }}">
            @csrf
            @method('PUT')

            <x-panel title="Pengantar" subtitle="Teks pembuka di atas daftar anggota pada halaman Editorial Team publik.">
                <x-slot:actions>
                    <x-button type="submit" variant="gold" size="sm">Simpan pengantar</x-button>
                </x-slot:actions>

                <div class="p-5">
                    <x-rich-editor name="editorial_intro" :value="$journal->editorial_intro"
                                   :upload-url="route('journal.manage.pages.image', $journal)" />
                </div>
            </x-panel>
        </form>

        <x-panel title="Peran" subtitle="Anggota dikelompokkan per peran, sesuai urutan di bawah.">
            <form method="POST" action="{{ route('journal.manage.team.roles.store', $journal) }}" class="flex flex-wrap items-start gap-3 border-b border-line p-5">
                @csrf
                <div class="min-w-0 flex-1 basis-64">
                    <x-input size="compact" name="name" aria-label="Nama peran baru" placeholder="Nama peran baru, contoh: Dewan Penasihat" required />
                </div>
                <x-button type="submit" variant="gold" size="sm">Tambah peran</x-button>
            </form>

            <ul class="divide-y divide-line">
                @foreach ($roles as $role)
                    <li class="space-y-3 px-5 py-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <form method="POST" action="{{ route('journal.manage.team.roles.update', [$journal, $role]) }}" class="flex min-w-0 flex-1 basis-56 items-center gap-2">
                                @csrf @method('PUT')
                                <input type="text" name="name" value="{{ $role->name }}" maxlength="80" aria-label="Nama peran" class="min-w-0 flex-1 rounded-md border border-control bg-white px-3 py-1.5 text-sm font-semibold focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold/20">
                                <x-button type="submit" size="sm" variant="ghost" class="border border-gold hover:bg-gold-soft!">Simpan</x-button>
                            </form>
                            <form method="POST" action="{{ route('journal.manage.team.roles.move', [$journal, $role]) }}" class="flex gap-1">
                                @csrf
                                <button name="direction" value="up" class="{{ $iconBtn }}" title="Naikkan peran" aria-label="Naikkan peran" @disabled($loop->first)>↑</button>
                                <button name="direction" value="down" class="{{ $iconBtn }}" title="Turunkan peran" aria-label="Turunkan peran" @disabled($loop->last)>↓</button>
                            </form>
                            <x-button size="sm" variant="ghost" class="border border-gold hover:bg-gold-soft!" :href="route('journal.manage.team.members.create', [$journal, 'role' => $role->id])">+ Anggota</x-button>
                            <form method="POST" action="{{ route('journal.manage.team.roles.destroy', [$journal, $role]) }}"
                                  data-confirm="Hapus peran {{ $role->name }} beserta {{ $role->members->count() }} anggotanya?">
                                @csrf @method('DELETE')
                                <button class="{{ $iconBtn }} text-bad! hover:bg-bad-soft!" title="Hapus peran" aria-label="Hapus peran"><x-icon name="trash" class="h-4 w-4" /></button>
                            </form>
                        </div>
                        @error('name')
                            <p class="text-xs font-medium text-bad">{{ $message }}</p>
                        @enderror

                        @forelse ($role->members as $member)
                            <div class="flex flex-wrap items-center gap-3 rounded-md bg-cream/60 px-3 py-2">
                                @if ($member->photoUrl())
                                    <img src="{{ $member->photoUrl() }}" alt="" class="h-10 w-10 shrink-0 rounded-full object-cover">
                                @else
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-navy text-xs font-bold text-gold-soft" aria-hidden="true">{{ $member->initials() }}</span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-ink">{{ $member->name }}</p>
                                    <p class="truncate text-xs text-muted">{{ $member->affiliation ?: 'Tanpa afiliasi' }}</p>
                                </div>
                                <form method="POST" action="{{ route('journal.manage.team.members.move', [$journal, $member]) }}" class="flex gap-1">
                                    @csrf
                                    <button name="direction" value="up" class="{{ $iconBtn }}" title="Naikkan" aria-label="Naikkan anggota" @disabled($loop->first)>↑</button>
                                    <button name="direction" value="down" class="{{ $iconBtn }}" title="Turunkan" aria-label="Turunkan anggota" @disabled($loop->last)>↓</button>
                                </form>
                                <a href="{{ route('journal.manage.team.members.edit', [$journal, $member]) }}" class="{{ $iconBtn }}" title="Ubah anggota" aria-label="Ubah anggota"><x-icon name="pen-line" class="h-4 w-4" /></a>
                                <form method="POST" action="{{ route('journal.manage.team.members.destroy', [$journal, $member]) }}"
                                      data-confirm="Hapus anggota {{ $member->name }} secara permanen? Fotonya ikut dihapus dari penyimpanan.">
                                    @csrf @method('DELETE')
                                    <button class="{{ $iconBtn }} text-bad! hover:bg-bad-soft!" title="Hapus anggota" aria-label="Hapus anggota {{ $member->name }}"><x-icon name="trash" class="h-4 w-4" /></button>
                                </form>
                            </div>
                        @empty
                            <p class="text-xs text-muted">Belum ada anggota pada peran ini.</p>
                        @endforelse
                    </li>
                @endforeach
            </ul>
        </x-panel>

        @if ($journal->isActive())
            <p class="text-sm"><a href="{{ route('journal.team', $journal) }}" target="_blank" rel="noopener" class="font-semibold text-gold hover:text-gold-dark">Lihat halaman publik →</a></p>
        @endif
    </div>
</x-layouts.app>
