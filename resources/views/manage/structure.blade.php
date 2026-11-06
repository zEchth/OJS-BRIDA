<x-layouts.app title="Seksi & Jenis Naskah" heading="Seksi & Jenis Naskah">
    @php
        $iconBtn = 'inline-flex h-8 w-8 items-center justify-center rounded-md border border-line bg-white text-ink/70 transition hover:bg-sand hover:text-ink';
    @endphp

    {{-- Seksi --}}
    <x-panel title="Seksi" subtitle="Author memilih salah satu seksi saat mengirim naskah. Section Editor ditugaskan per seksi.">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[11px] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th class="px-5 py-3">Seksi</th>
                        <th class="px-5 py-3">Section Editor</th>
                        <th class="px-5 py-3 text-right">Naskah</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($sections as $section)
                        <tr class="hover:bg-cream/60">
                            <td class="max-w-sm px-5 py-4">
                                <p class="font-semibold text-ink">{{ $section->name }}</p>
                                @if ($section->description)
                                    <p class="mt-0.5 text-xs text-muted">{{ str($section->description)->limit(90) }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse ($section->editors as $editor)
                                        <x-badge tone="neutral">{{ $editor->name }}</x-badge>
                                    @empty
                                        <x-badge tone="warn">Belum ada</x-badge>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-5 py-4 text-right font-semibold">{{ $sectionUsage->get($section->id, 0) }}</td>
                            <td class="px-5 py-4">
                                @if ($section->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end">
                                    <a href="{{ route('journal.manage.sections.edit', [$journal, $section]) }}" class="{{ $iconBtn }}" title="Ubah seksi" aria-label="Ubah seksi">
                                        <x-icon name="pen-line" class="h-4 w-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-muted">Belum ada seksi. Tambahkan minimal satu seksi agar author bisa mengirim naskah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('journal.manage.sections.store', $journal) }}" class="grid gap-4 border-t border-line p-5 sm:grid-cols-3">
            @csrf
            <x-input name="section_name" label="Nama seksi baru" />
            <x-input name="section_description" label="Deskripsi (opsional)" />
            <div class="flex items-start sm:pt-7">
                <x-button type="submit" variant="gold">Tambah seksi</x-button>
            </div>
        </form>
    </x-panel>

    {{-- Jenis naskah --}}
    <x-panel class="mt-8" title="Jenis naskah" subtitle="Contoh: Artikel Riset, Studi Kasus, Artikel Ulasan.">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[11px] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th class="px-5 py-3">Jenis naskah</th>
                        <th class="px-5 py-3 text-right">Naskah</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($types as $type)
                        <tr class="hover:bg-cream/60">
                            <td class="max-w-sm px-5 py-4">
                                <p class="font-semibold text-ink">{{ $type->name }}</p>
                                @if ($type->description)
                                    <p class="mt-0.5 text-xs text-muted">{{ str($type->description)->limit(90) }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right font-semibold">{{ $typeUsage->get($type->id, 0) }}</td>
                            <td class="px-5 py-4">
                                @if ($type->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end">
                                    <a href="{{ route('journal.manage.types.edit', [$journal, $type]) }}" class="{{ $iconBtn }}" title="Ubah jenis naskah" aria-label="Ubah jenis naskah">
                                        <x-icon name="pen-line" class="h-4 w-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-muted">Belum ada jenis naskah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('journal.manage.types.store', $journal) }}" class="grid gap-4 border-t border-line p-5 sm:grid-cols-3">
            @csrf
            <x-input name="type_name" label="Nama jenis naskah baru" />
            <x-input name="type_description" label="Deskripsi (opsional)" />
            <div class="flex items-start sm:pt-7">
                <x-button type="submit" variant="gold">Tambah jenis</x-button>
            </div>
        </form>
    </x-panel>
</x-layouts.app>