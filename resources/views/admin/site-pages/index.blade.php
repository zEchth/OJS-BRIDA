<x-layouts.app title="Halaman Portal" heading="Halaman Portal">
    @php
        $iconBtn = 'inline-flex h-9 w-9 pointer-coarse:h-11 pointer-coarse:w-11 items-center justify-center rounded-md border border-line-strong bg-white text-ink-soft transition hover:bg-sand hover:text-ink';
        $routes  = ['tentang' => 'site.tentang', 'legalitas' => 'site.legalitas', 'akreditasi' => 'site.akreditasi', 'kebijakan-privasi' => 'site.privacy'];
    @endphp

    <x-panel title="Halaman portal">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand eyebrow font-bold text-ink-soft">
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
                            <td class="px-5 py-4 text-ink-soft">{{ \App\Support\Wita::format($page->updated_at, 'j M Y H.i') }}</td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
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

    {{-- Kontak portal: tampil di footer semua halaman publik (portal dan jurnal) --}}
    <x-panel class="mt-stack" title="Kontak portal" subtitle="Tampil di footer semua halaman publik. Telepon dan jam layanan disembunyikan bila kosong.">
        <form method="POST" action="{{ route('admin.site-contact.update') }}" class="grid gap-5 p-panel sm:grid-cols-2">
            @csrf
            @method('PUT')

            <div class="sm:col-span-2">
                <x-textarea name="address" label="Alamat" rows="2" maxlength="500" required :value="$contact->address" />
            </div>
            <x-input name="email" type="email" label="Email" maxlength="150" required :value="$contact->email" />
            <x-input name="phone" type="tel" label="Telepon" maxlength="50" placeholder="(0411) 123456" :value="$contact->phone" hint="Opsional." />
            <div class="sm:col-span-2">
                <x-input name="service_hours" label="Jam layanan" maxlength="150" placeholder="Senin–Jumat, 08.00–16.00 WITA" :value="$contact->service_hours" hint="Opsional." />
            </div>

            <div class="flex justify-end border-t border-line pt-4 sm:col-span-2">
                <x-button type="submit" variant="gold">Simpan kontak</x-button>
            </div>
        </form>
    </x-panel>
</x-layouts.app>
