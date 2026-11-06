{{-- manage/section-edit.blade.php --}}
<x-layouts.app title="Ubah Seksi" heading="Ubah Seksi">
    <x-slot:actions>
        <x-button variant="outline" size="sm" :href="route('journal.manage.structure', $journal)">
            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
            Seksi & Jenis Naskah
        </x-button>
    </x-slot:actions>

    @php $isActive = session()->hasOldInput() ? (bool) old('is_active') : (bool) $section->is_active; @endphp

    <div class="max-w-3xl space-y-6">
        <form method="POST" action="{{ route('journal.manage.sections.update', [$journal, $section]) }}">
            @csrf
            @method('PUT')

            <x-panel title="Data seksi">
                <div class="space-y-5 p-5">
                    <x-input name="name" label="Nama seksi" :value="$section->name" required />
                    <x-textarea name="description" label="Deskripsi" rows="3" :value="$section->description" />

                    <x-toggle name="is_active" value="1" :checked="$isActive"
                              label="Seksi aktif"
                              description="Seksi nonaktif tidak bisa dipilih author, naskah lama tetap aman." />
                </div>

                <x-slot:footer>
                    <div class="flex justify-end">
                        <x-button type="submit" variant="gold">Simpan perubahan</x-button>
                    </div>
                </x-slot:footer>
            </x-panel>
        </form>

        <x-panel title="Section Editor" subtitle="EIC memilih Section Editor untuk naskah dari antara editor yang menangani seksi ini.">
            @if ($section->editors->isEmpty())
                <div class="p-5">
                    <x-empty-state title="Belum ada Section Editor" icon="users">
                        Belum ada Section Editor pada seksi ini. Tambahkan lewat formulir di bawah.
                    </x-empty-state>
                </div>
            @else
                <div class="divide-y divide-line-soft">
                    @foreach ($section->editors as $editor)
                        <div class="flex items-center justify-between gap-4 px-5 py-3 transition-colors hover:bg-gold-soft/40">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-navy text-xs font-bold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($editor->name, 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-ink">{{ $editor->name }}</p>
                                    <p class="truncate text-xs text-ink/70">{{ $editor->email }}</p>
                                </div>
                            </div>
                            <form method="POST" action="{{ route('journal.manage.sections.editors.destroy', [$journal, $section, $editor]) }}"
                                  onsubmit="return confirm('Lepas {{ addslashes($editor->name) }} dari seksi ini?')">
                                @csrf
                                @method('DELETE')
                                <x-text-action tone="bad">Lepas</x-text-action>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif

            <x-slot:footer>
                @if (count($candidates) > 0)
                    <form method="POST" action="{{ route('journal.manage.sections.editors.store', [$journal, $section]) }}" class="grid gap-4 py-1 sm:grid-cols-3">
                        @csrf
                        <div class="sm:col-span-2">
                            <x-select name="user_id" label="Tambah Section Editor" placeholder="Pilih pengguna" :options="$candidates" />
                        </div>
                        <div class="flex items-start sm:pt-[26px]">
                            <x-button type="submit" variant="gold">Tambahkan</x-button>
                        </div>
                    </form>
                @else
                    <p class="py-1 text-sm text-ink/80">
                        Tidak ada kandidat. Pengguna harus berperan Section Editor di jurnal ini terlebih dahulu, tambahkan lewat menu
                        <a href="{{ route('journal.manage.members.index', $journal) }}" class="font-semibold text-gold-dark underline-offset-2 hover:text-gold hover:underline">Pengguna & Peran</a>.
                    </p>
                @endif
            </x-slot:footer>
        </x-panel>

        <x-panel title="Hapus seksi" class="border-bad/30">
            <form method="POST" action="{{ route('journal.manage.sections.destroy', [$journal, $section]) }}"
                  onsubmit="return confirm('Hapus seksi ini secara permanen?')"
                  class="flex flex-wrap items-center justify-between gap-4 p-5">
                @csrf
                @method('DELETE')
                <p class="max-w-md text-sm text-ink/80">Hanya bisa dihapus bila belum ada naskah yang memakainya. Bila sudah dipakai, nonaktifkan saja.</p>
                <x-button type="submit" variant="danger" size="sm"><x-icon name="trash" class="h-4 w-4" /> Hapus seksi</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>
