{{-- manage/partials/section-editors-panel.blade.php -- Panel samping "Section Editor" satu seksi: tambah dari pengguna
     berperan Section Editor aktif dan lepas dari seksi (perannya tidak dicabut). Setiap tindakan langsung tersimpan lalu
     panel terbuka lagi (flash/old `members_panel`). Param: $section, $journal, $eligibleEditors; dibuka lewat Alpine
     `membersOpen` milik baris pemanggil. --}}
@php
    $available = $eligibleEditors->whereNotIn('id', $section->editors->pluck('id'));
    $isTarget  = (int) session('members_panel', old('members_panel')) === $section->id;
    $link      = 'font-semibold text-gold-dark underline underline-offset-2 hover:text-ink';
@endphp

<x-side-panel model="membersOpen" :title="'Section Editor: '.$section->name" readonly width="max-w-xl">
    <div class="space-y-4 text-left">
        @if ($isTarget && session('status'))
            <x-alert type="success">{{ session('status') }}</x-alert>
        @endif

        @if ($available->isNotEmpty())
            <form method="POST" action="{{ route('journal.manage.sections.editors.store', [$journal, $section]) }}">
                @csrf
                <input type="hidden" name="members_panel" value="{{ $section->id }}">
                <label for="section-editor-add-{{ $section->id }}" class="mb-1.5 block text-sm font-semibold text-ink">Tambah Section Editor</label>
                <div class="flex flex-wrap gap-2">
                    <div class="relative min-w-0 flex-1 basis-56">
                        <select id="section-editor-add-{{ $section->id }}" name="user_id" required
                                class="block w-full cursor-pointer appearance-none rounded-md border border-control bg-white py-2 pl-3 pr-9 text-sm text-ink shadow-xs transition duration-200 hover:border-ink/60 focus:border-gold focus:outline-none focus:ring-4 focus:ring-gold/20">
                            <option value="">Pilih pengguna</option>
                            @foreach ($available as $user)
                                <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                    </div>
                    <x-button type="submit" variant="gold" size="sm"><x-icon name="plus" class="h-4 w-4" /> Tambah</x-button>
                </div>
                @if ($isTarget) @error('user_id') <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p> @enderror @endif
            </form>
        @else
            <p class="text-sm text-ink-soft">
                {{ $eligibleEditors->isEmpty() ? 'Belum ada Section Editor di jurnal ini.' : 'Semua Section Editor jurnal ini sudah masuk seksi ini.' }}
                Beri peran Section Editor lewat menu <a href="{{ route('journal.manage.members.index', $journal) }}" class="{{ $link }}">Pengguna &amp; Peran</a>.
            </p>
        @endif

        @if ($section->editors->isEmpty())
            <p class="rounded-lg border border-dashed border-line-strong px-4 py-8 text-center text-sm text-muted">Belum ada Section Editor. Naskah di seksi ini belum bisa diteruskan ke review.</p>
        @else
            <ul class="divide-y divide-line rounded-lg border border-line-strong">
                @foreach ($section->editors->sortBy('name') as $editor)
                    <li class="flex items-center gap-3 px-4 py-3 text-sm">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-ink">{{ $editor->name }}</p>
                            <p class="truncate text-xs text-muted">{{ $editor->email }}</p>
                        </div>
                        @unless ($eligibleEditors->contains('id', $editor->id))
                            <x-badge tone="warn" title="Akun atau peran Section Editor-nya tidak aktif">Tidak aktif</x-badge>
                        @endunless
                        <form method="POST" action="{{ route('journal.manage.sections.editors.destroy', [$journal, $section, $editor]) }}"
                              data-confirm="Lepas {{ $editor->name }} dari seksi {{ $section->name }}? Perannya sebagai Section Editor tidak dicabut.">
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" variant="outline" size="icon" title="Lepas dari seksi" aria-label="Lepas {{ $editor->name }} dari seksi">
                                <x-icon name="x" class="h-4 w-4 text-bad" />
                            </x-button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-side-panel>
