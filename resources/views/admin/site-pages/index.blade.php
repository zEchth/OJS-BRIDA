<x-layouts.app title="Halaman Portal" heading="Halaman Portal">
    @php
        $iconBtn = 'inline-flex h-9 w-9 pointer-coarse:h-11 pointer-coarse:w-11 items-center justify-center rounded-md border border-line-strong bg-white text-ink/70 transition hover:bg-sand hover:text-ink';
        $routes  = ['tentang' => 'site.tentang', 'legalitas' => 'site.legalitas', 'akreditasi' => 'site.akreditasi'];
    @endphp

    <x-panel title="Halaman portal" subtitle="Tampil di menu navbar portal. Isinya diatur di sini; halaman yang nonaktif atau kosong menampilkan pesan ramah kepada pengunjung.">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[0.6875rem] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th scope="col" class="px-5 py-3">Halaman</th>
                        <th scope="col" class="px-5 py-3">Konten</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3">Diperbarui</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($pages as $page)
                        <tr class="hover:bg-cream/60">
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.site-pages.show', $page) }}" class="font-semibold text-ink transition hover:text-gold-dark focus:outline-none focus-visible:underline">{{ $page->title }}</a>
                                <p class="text-xs text-muted">/{{ $page->slug }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if (filled($page->content)) <x-badge tone="ok">Terisi</x-badge> @else <x-badge tone="warn">Kosong</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">
                                @if ($page->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                            </td>
                            <td class="px-5 py-4 text-ink/80">{{ \App\Support\Wita::format($page->updated_at, 'j M Y H.i') }}</td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.site-pages.show', $page) }}" class="{{ $iconBtn }}" title="Lihat detail halaman" aria-label="Lihat detail halaman {{ $page->title }}">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                    @if (isset($routes[$page->slug]))
                                        <a href="{{ route($routes[$page->slug]) }}" target="_blank" rel="noopener" class="{{ $iconBtn }}" title="Lihat halaman publik" aria-label="Lihat halaman publik {{ $page->title }}">
                                            <x-icon name="external-link" class="h-4 w-4" />
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-panel>
</x-layouts.app>
