<x-layouts.app title="Tim Editorial" heading="Atur Jurnal">
    @php
        $iconBtn = 'inline-flex h-8 w-8 pointer-coarse:h-11 pointer-coarse:w-11 items-center justify-center rounded-md border border-line-strong bg-white text-ink/70 transition hover:bg-sand hover:text-ink disabled:opacity-40';
        $roleMap = $roles->mapWithKeys(fn ($role) => [(string) $role->id => [
            'name'       => $role->name,
            'update_url' => route('journal.manage.team.roles.update', [$journal, $role]),
        ]])->all();
        $roleMap['new'] = ['name' => '', 'update_url' => route('journal.manage.team.roles.store', $journal)];

        $blankMember = ['role' => (string) ($roles->first()?->id ?? ''), 'name' => '', 'affiliation' => '', 'orcid' => '', 'email' => '', 'show_email' => false, 'photo_url' => null];
        $memberMap = $roles->flatMap->members->mapWithKeys(fn ($m) => [(string) $m->id => [
            'role'        => (string) $m->editorial_role_id,
            'name'        => $m->name,
            'affiliation' => (string) $m->affiliation,
            'orcid'       => (string) $m->orcid,
            'email'       => (string) $m->email,
            'show_email'  => (bool) $m->show_email,
            'photo_url'   => $m->photoUrl(),
            'update_url'  => route('journal.manage.team.members.update', [$journal, $m]),
        ]])->all();
        $memberMap['new'] = $blankMember + ['update_url' => route('journal.manage.team.members.store', $journal)];

        $oldRole   = old('_editing_role') ?: null;
        $oldMember = old('_editing_member') ?: null;
        $introHtml = \App\Support\RichText::render($journal->editorial_intro);
    @endphp

    <x-content-tabs :journal="$journal" active="team" />

    <div class="space-y-6" x-data="{
            introOpen: {{ $errors->has('editorial_intro') ? 'true' : 'false' }},
            roleEditing: @js($oldRole),
            roleForm: { name: @js($oldRole ? (string) old('name') : '') },
            roles: @js($roleMap),
            memberEditing: @js($oldMember),
            member: @js($oldMember ? ['role' => (string) old('editorial_role_id'), 'name' => (string) old('name'), 'affiliation' => (string) old('affiliation'), 'orcid' => (string) old('orcid'), 'email' => (string) old('email'), 'show_email' => (bool) old('show_email'), 'photo_url' => $memberMap[$oldMember]['photo_url'] ?? null] : $blankMember),
            members: @js($memberMap),
            editRole(id) { this.roleForm = { name: this.roles[id].name }; this.roleEditing = id; },
            editMember(id, role = null) { this.member = { ...this.members[id], role: role ? String(role) : this.members[id].role }; this.memberEditing = id; },
         }" x-on:keydown.escape.window="roleEditing = null">
        <x-panel title="Pengantar" subtitle="Teks pembuka di atas daftar anggota pada halaman Editorial Team publik.">
            <x-slot:actions>
                <x-button type="button" variant="gold" size="sm" x-on:click="introOpen = true">
                    <x-icon name="pen-line" class="h-4 w-4" /> Edit
                </x-button>
            </x-slot:actions>

            <div class="p-5">
                @if (filled($introHtml))
                    <div class="rich-content">{!! $introHtml !!}</div>
                @else
                    <p class="text-sm text-muted">Pengantar belum diisi.</p>
                @endif
            </div>
        </x-panel>

        <x-panel title="Peran" subtitle="Anggota dikelompokkan per peran, sesuai urutan di bawah.">
            <x-slot:actions>
                <x-button type="button" variant="gold" size="sm" x-on:click="editRole('new')">
                    <x-icon name="plus" class="h-4 w-4" /> Tambah peran
                </x-button>
            </x-slot:actions>

            <ul class="divide-y divide-line">
                @foreach ($roles as $role)
                    <li class="space-y-3 px-5 py-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="min-w-0 flex-1 basis-56 truncate text-sm font-bold text-ink">{{ $role->name }}</h3>
                            <button type="button" x-on:click="editRole('{{ $role->id }}')" class="{{ $iconBtn }}" title="Ubah nama peran" aria-label="Ubah nama peran {{ $role->name }}"><x-icon name="pen-line" class="h-4 w-4" /></button>
                            <form method="POST" action="{{ route('journal.manage.team.roles.move', [$journal, $role]) }}" class="flex gap-1">
                                @csrf
                                <button name="direction" value="up" class="{{ $iconBtn }}" title="Naikkan peran" aria-label="Naikkan peran" @disabled($loop->first)>↑</button>
                                <button name="direction" value="down" class="{{ $iconBtn }}" title="Turunkan peran" aria-label="Turunkan peran" @disabled($loop->last)>↓</button>
                            </form>
                            <x-button type="button" size="sm" variant="ghost" class="border border-gold hover:bg-gold-soft!" x-on:click="editMember('new', {{ $role->id }})">+ Anggota</x-button>
                            <form method="POST" action="{{ route('journal.manage.team.roles.destroy', [$journal, $role]) }}"
                                  data-confirm="Hapus peran {{ $role->name }} beserta {{ $role->members->count() }} anggotanya?">
                                @csrf @method('DELETE')
                                <button class="{{ $iconBtn }} text-bad! hover:bg-bad-soft!" title="Hapus peran" aria-label="Hapus peran"><x-icon name="trash" class="h-4 w-4" /></button>
                            </form>
                        </div>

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
                                <button type="button" x-on:click="editMember('{{ $member->id }}')" class="{{ $iconBtn }}" title="Ubah anggota" aria-label="Ubah anggota {{ $member->name }}"><x-icon name="pen-line" class="h-4 w-4" /></button>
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

        {{-- Pengantar --}}
        <x-side-panel model="introOpen" title="Ubah pengantar" :action="route('journal.manage.team.intro.update', $journal)" method="PUT" submit="Simpan pengantar">
            <x-rich-editor name="editorial_intro" :value="$journal->editorial_intro" :upload-url="route('journal.manage.pages.image', $journal)" />
            @error('editorial_intro')
                <p class="text-xs font-medium text-bad">{{ $message }}</p>
            @enderror
        </x-side-panel>

        {{-- Peran: tambah dan ubah nama --}}
        <x-form-modal model="roleEditing !== null" close="roleEditing = null" action-bind="roles[roleEditing]?.update_url" title-bind="roleEditing === 'new' ? 'Tambah peran' : 'Ubah nama peran'" submit="Simpan peran">
            <input type="hidden" name="_editing_role" x-bind:value="roleEditing">
            <input type="hidden" name="_method" value="PUT" x-bind:disabled="roleEditing === 'new'">
            <x-input size="compact" name="name" label="Nama peran" placeholder="Contoh: Dewan Penasihat" x-model="roleForm.name" required />
        </x-form-modal>

        {{-- Anggota: tambah dan ubah --}}
        <x-side-panel model="memberEditing !== null" close="memberEditing = null" enctype="multipart/form-data" action-bind="members[memberEditing]?.update_url"
                      title-bind="memberEditing === 'new' ? 'Anggota baru' : 'Ubah anggota'" submit="Simpan anggota" width="max-w-xl">
            <input type="hidden" name="_editing_member" x-bind:value="memberEditing">
            <input type="hidden" name="_method" value="PUT" x-bind:disabled="memberEditing === 'new'">

            <x-select size="compact" name="editorial_role_id" label="Peran" :options="$roles->pluck('name', 'id')->all()" x-model="member.role" required />
            <x-input size="compact" name="name" label="Nama lengkap (beserta gelar)" x-model="member.name" required />
            <x-input size="compact" name="affiliation" label="Afiliasi" x-model="member.affiliation" />

            <div class="grid gap-5 sm:grid-cols-2">
                <x-input size="compact" name="orcid" label="ORCID" x-model="member.orcid" placeholder="0000-0000-0000-0000" hint="Format 0000-0000-0000-0000." />
                <x-input size="compact" name="email" type="email" label="Email" x-model="member.email" />
            </div>

            <x-toggle name="show_email" value="1" x-model="member.show_email" label="Tampilkan email di halaman publik" description="Bawaannya tersembunyi demi privasi." />

            <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                <img x-show="member.photo_url" x-cloak x-bind:src="member.photo_url" alt="Foto anggota" class="h-24 w-24 shrink-0 rounded-full object-cover">
                <div class="min-w-0 flex-1 space-y-3">
                    <x-file-upload :max-size="5 * 1024 * 1024" name="photo" label="Foto" accept=".jpg,.jpeg,.png,.webp" hint="JPG, PNG, atau WEBP, maksimal 5 MB. Tanpa foto, tampil avatar berinisial." />
                    <div x-show="member.photo_url" x-cloak>
                        <x-toggle name="remove_photo" value="1" label="Hapus foto saat ini" />
                    </div>
                </div>
            </div>
        </x-side-panel>
    </div>
</x-layouts.app>
