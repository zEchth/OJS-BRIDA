<x-layouts.app title="Template Manuskrip" heading="Atur Jurnal">
    @php
        $iconBtn = 'inline-flex h-9 w-9 pointer-coarse:h-11 pointer-coarse:w-11 items-center justify-center rounded-md border border-line-strong bg-white text-ink/70 transition hover:bg-sand hover:text-ink';
    @endphp

    <x-content-tabs :journal="$journal" active="templates" />

    <x-panel title="Template manuskrip"
             subtitle="Berkas contoh format naskah yang bisa diunduh calon author di halaman jurnal dan pada langkah Kirim Naskah. Hanya template aktif yang tampil kepada publik.">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[11px] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th scope="col" class="px-5 py-3">Label</th>
                        <th scope="col" class="px-5 py-3">Jenis naskah</th>
                        <th scope="col" class="px-5 py-3">Bahasa</th>
                        <th scope="col" class="px-5 py-3">Berkas</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($templates as $template)
                        <tr class="hover:bg-cream/60">
                            <td class="px-5 py-4 font-semibold text-ink">{{ $template->label }}</td>
                            <td class="px-5 py-4 text-ink/80">{{ $template->manuscriptType?->name ?? 'Semua jenis' }}</td>
                            <td class="px-5 py-4 text-ink/80">{{ $languages[$template->language] ?? '-' }}</td>
                            <td class="px-5 py-4">
                                <a href="{{ route('journal.manage.templates.download', [$journal, $template]) }}" class="font-medium text-ink underline decoration-gold underline-offset-2">{{ $template->file_name }}</a>
                                <span class="block text-xs text-muted">{{ number_format(($template->file_size ?? 0) / 1024, 0, ',', '.') }} KB</span>
                            </td>
                            <td class="px-5 py-4">
                                @if ($template->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end">
                                    <a href="{{ route('journal.manage.templates.edit', [$journal, $template]) }}" class="{{ $iconBtn }}" title="Ubah template" aria-label="Ubah template">
                                        <x-icon name="pen-line" class="h-4 w-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-muted">Belum ada template. Unggah di bawah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('journal.manage.templates.store', $journal) }}" enctype="multipart/form-data" class="space-y-4 border-t border-line p-5">
            @csrf
            <div class="grid gap-4 md:grid-cols-3">
                <x-input size="compact" name="label" label="Label template" placeholder="Template Artikel Bahasa Indonesia" required />
                <x-select size="compact" name="manuscript_type_id" label="Jenis naskah" :options="$types" placeholder="Semua jenis" />
                <x-select size="compact" name="language" label="Bahasa" :options="$languages" placeholder="Tidak ditentukan" />
            </div>

            <div class="flex flex-wrap items-start gap-3">
                <div class="min-w-0 flex-1 basis-64">
                    <x-file-field name="file" label="Berkas template" accept=".docx,.doc,.odt,.rtf,.pdf"
                                  hint="DOCX, DOC, ODT, RTF, atau PDF. Maksimal 10 MB." required />
                </div>
                <x-button type="submit" variant="gold" class="sm:mt-[1.625rem]">Unggah template</x-button>
            </div>
        </form>
    </x-panel>
</x-layouts.app>
