<x-layouts.app title="Peran" heading="Peran">
    <x-panel title="Peran dalam sistem" subtitle="Ketujuh peran bersifat tetap karena menentukan hak akses dan alur editorial. Penetapan ke pengguna dilakukan di menu Pengguna.">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[0.6875rem] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th scope="col" class="px-5 py-3">Peran</th>
                        <th scope="col" class="px-5 py-3">Cakupan</th>
                        <th scope="col" class="px-5 py-3">Tanggung jawab</th>
                        <th scope="col" class="px-5 py-3 text-right">Aktif</th>
                        <th scope="col" class="px-5 py-3 text-right">Menunggu</th>
                        <th scope="col" class="px-5 py-3 text-right">Nonaktif</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($roles as $role)
                        @php $c = $counts->get($role->id); @endphp
                        <tr class="hover:bg-cream/60">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $role->name }}</p>
                                <p class="text-xs text-muted">{{ $role->slug }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if ($role->scope === 'system') <x-badge tone="navy">Global</x-badge> @else <x-badge tone="neutral">Per jurnal</x-badge> @endif
                            </td>
                            <td class="max-w-md px-5 py-4 text-ink/80">{{ $descriptions[$role->slug] ?? '' }}</td>
                            <td class="px-5 py-4 text-right font-semibold">{{ (int) ($c->active ?? 0) }}</td>
                            <td class="px-5 py-4 text-right font-semibold {{ (int) ($c->pending ?? 0) > 0 ? 'text-warn' : '' }}">{{ (int) ($c->pending ?? 0) }}</td>
                            <td class="px-5 py-4 text-right text-ink/80">{{ (int) ($c->inactive ?? 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-panel>
</x-layouts.app>