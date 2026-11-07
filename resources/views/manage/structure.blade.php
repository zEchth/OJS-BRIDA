{{-- manage/structure.blade.php --}}
<x-layouts.app title="Seksi & Jenis Naskah" heading="Seksi & Jenis Naskah">
    {{-- Seksi --}}
    <x-panel title="Seksi" subtitle="Author memilih salah satu seksi saat mengirim naskah. Section Editor ditugaskan per seksi.">
        @if ($sections->isEmpty())
            <div class="p-5">
                <x-empty-state title="Belum ada seksi">
                    Tambahkan minimal satu seksi agar author bisa mengirim naskah.
                </x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">Seksi</th>
                        <th scope="col" class="px-5 py-3">Section Editor</th>
                        <th scope="col" class="px-5 py-3 text-right">Naskah</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($sections as $section)
                    <tr>
                        <td class="max-w-sm px-5 py-4">
                            <a href="{{ route('journal.manage.sections.edit', [$journal, $section]) }}" class="font-semibold text-ink transition hover:text-gold-dark focus:outline-none focus-visible:underline">{{ $section->name }}</a>
                            @if ($section->description)
                                <p class="mt-0.5 text-xs text-ink/70">{{ str($section->description)->limit(90) }}</p>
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
                        <td class="px-5 py-4 text-right font-semibold tabular-nums">{{ $sectionUsage->get($section->id, 0) }}</td>
                        <td class="px-5 py-4">
                            @if ($section->is_active) <x-badge tone="ok" :dot="true">Aktif</x-badge> @else <x-badge tone="neutral" :dot="true">Nonaktif</x-badge> @endif
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex justify-end">
                                <x-button variant="outline" size="icon" :href="route('journal.manage.sections.edit', [$journal, $section])" title="Ubah seksi" aria-label="Ubah seksi {{ $section->name }}">
                                    <x-icon name="pen-line" class="h-4 w-4" />
                                </x-button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif

        <x-slot:footer>
            <form method="POST" action="{{ route('journal.manage.sections.store', $journal) }}" class="grid gap-4 py-1 sm:grid-cols-3">
                @csrf
                <x-input name="section_name" label="Nama seksi baru" />
                <x-input name="section_description" label="Deskripsi (opsional)" />
                <div class="flex items-start sm:pt-[26px]">
                    <x-button type="submit" variant="gold">Tambah seksi</x-button>
                </div>
            </form>
        </x-slot:footer>
    </x-panel>

    {{-- Jenis naskah --}}
    <x-panel class="mt-8" title="Jenis naskah" subtitle="Contoh: Artikel Riset, Studi Kasus, Artikel Ulasan.">
        @if ($types->isEmpty())
            <div class="p-5">
                <x-empty-state title="Belum ada jenis naskah">
                    Tambahkan jenis naskah, misalnya Artikel Riset atau Studi Kasus, agar author bisa memilihnya saat mengirim naskah.
                </x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">Jenis naskah</th>
                        <th scope="col" class="px-5 py-3 text-right">Naskah</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($types as $type)
                    <tr>
                        <td class="max-w-sm px-5 py-4">
                            <a href="{{ route('journal.manage.types.edit', [$journal, $type]) }}" class="font-semibold text-ink transition hover:text-gold-dark focus:outline-none focus-visible:underline">{{ $type->name }}</a>
                            @if ($type->description)
                                <p class="mt-0.5 text-xs text-ink/70">{{ str($type->description)->limit(90) }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right font-semibold tabular-nums">{{ $typeUsage->get($type->id, 0) }}</td>
                        <td class="px-5 py-4">
                            @if ($type->is_active) <x-badge tone="ok" :dot="true">Aktif</x-badge> @else <x-badge tone="neutral" :dot="true">Nonaktif</x-badge> @endif
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex justify-end">
                                <x-button variant="outline" size="icon" :href="route('journal.manage.types.edit', [$journal, $type])" title="Ubah jenis naskah" aria-label="Ubah jenis naskah {{ $type->name }}">
                                    <x-icon name="pen-line" class="h-4 w-4" />
                                </x-button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif

        <x-slot:footer>
            <form method="POST" action="{{ route('journal.manage.types.store', $journal) }}" class="grid gap-4 py-1 sm:grid-cols-3">
                @csrf
                <x-input name="type_name" label="Nama jenis naskah baru" />
                <x-input name="type_description" label="Deskripsi (opsional)" />
                <div class="flex items-start sm:pt-[26px]">
                    <x-button type="submit" variant="gold">Tambah jenis</x-button>
                </div>
            </form>
        </x-slot:footer>
    </x-panel>
</x-layouts.app>
