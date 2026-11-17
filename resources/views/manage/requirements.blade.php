<x-layouts.app title="Persyaratan Pengiriman" heading="Atur Jurnal">
    @php
        $iconBtn = 'inline-flex h-9 w-9 pointer-coarse:h-11 pointer-coarse:w-11 items-center justify-center rounded-md border border-line-strong bg-white text-ink/70 transition hover:bg-sand hover:text-ink disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-white';
    @endphp

    <x-content-tabs :journal="$journal" active="requirements" />

    <x-panel title="Checklist persyaratan pengiriman"
             subtitle="Ditampilkan kepada author pada langkah Persyaratan saat Kirim Naskah. Butir wajib harus dicentang sebelum author bisa melanjutkan.">
        <x-slot:actions>
            <x-button type="button" variant="gold" size="sm" x-on:click="$dispatch('open-add-requirement')">+ Persyaratan</x-button>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-sand text-[0.6875rem] font-bold uppercase tracking-wide text-ink/80">
                    <tr>
                        <th scope="col" class="px-5 py-3">Urutan</th>
                        <th scope="col" class="px-5 py-3">Persyaratan</th>
                        <th scope="col" class="px-5 py-3">Sifat</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($items as $item)
                        <tr class="hover:bg-cream/60">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-5 text-center text-xs font-semibold text-muted">{{ $loop->iteration }}</span>
                                    <form method="POST" action="{{ route('journal.manage.requirements.move', [$journal, $item]) }}">
                                        @csrf
                                        <input type="hidden" name="direction" value="up">
                                        <button type="submit" class="{{ $iconBtn }}" @disabled($loop->first) aria-label="Naikkan">↑</button>
                                    </form>
                                    <form method="POST" action="{{ route('journal.manage.requirements.move', [$journal, $item]) }}">
                                        @csrf
                                        <input type="hidden" name="direction" value="down">
                                        <button type="submit" class="{{ $iconBtn }}" @disabled($loop->last) aria-label="Turunkan">↓</button>
                                    </form>
                                </div>
                            </td>
                            <td class="max-w-xl px-5 py-4 text-ink">{{ $item->content }}</td>
                            <td class="px-5 py-4">
                                @if ($item->is_required) <x-badge tone="gold">Wajib</x-badge> @else <x-badge tone="neutral">Opsional</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">
                                @if ($item->is_active) <x-badge tone="ok">Aktif</x-badge> @else <x-badge tone="neutral">Nonaktif</x-badge> @endif
                            </td>
                            <td class="px-5 py-4">
                                @php
                                    $reopen     = (string) old('requirement_id') === (string) $item->id;
                                    $isRequired = $reopen ? (bool) old('is_required') : (bool) $item->is_required;
                                    $isActive   = $reopen ? (bool) old('is_active') : (bool) $item->is_active;
                                @endphp
                                <div class="flex justify-end gap-2" x-data="{ editOpen: {{ $reopen && $errors->has('content') ? 'true' : 'false' }} }" x-on:keydown.escape.window="editOpen = false">
                                    <button type="button" class="{{ $iconBtn }}" title="Ubah persyaratan" aria-label="Ubah persyaratan" x-on:click="editOpen = true">
                                        <x-icon name="pen-line" class="h-4 w-4" />
                                    </button>
                                    <form method="POST" action="{{ route('journal.manage.requirements.destroy', [$journal, $item]) }}"
                                          data-confirm="Hapus persyaratan ini secara permanen? Untuk menyembunyikan sementara, cukup nonaktifkan.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="{{ $iconBtn }} text-bad! hover:bg-bad-soft!" title="Hapus persyaratan" aria-label="Hapus persyaratan">
                                            <x-icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </form>

                                    <x-form-modal model="editOpen" title="Ubah persyaratan" :action="route('journal.manage.requirements.update', [$journal, $item])" method="PUT" submit="Simpan perubahan" width="max-w-xl">
                                        <input type="hidden" name="requirement_id" value="{{ $item->id }}">
                                        <x-textarea size="compact" name="content" label="Isi persyaratan" rows="5" maxlength="1000" :value="$reopen ? old('content') : $item->content" required />

                                        <label class="flex items-start gap-3 text-sm text-ink">
                                            <input type="checkbox" name="is_required" value="1" @checked($isRequired) class="mt-0.5 h-4 w-4 rounded border-control accent-gold">
                                            <span>
                                                <span class="font-semibold">Wajib dicentang author</span>
                                                <span class="block text-xs text-muted">Bila dimatikan, butir ini tetap tampil tetapi boleh dilewati.</span>
                                            </span>
                                        </label>

                                        <label class="flex items-start gap-3 text-sm text-ink">
                                            <input type="checkbox" name="is_active" value="1" @checked($isActive) class="mt-0.5 h-4 w-4 rounded border-control accent-gold">
                                            <span>
                                                <span class="font-semibold">Persyaratan aktif</span>
                                                <span class="block text-xs text-muted">Yang nonaktif tidak ditampilkan kepada author.</span>
                                            </span>
                                        </label>
                                    </x-form-modal>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-muted">Belum ada persyaratan. Klik <strong>+ Persyaratan</strong> untuk menambahkannya.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-panel>

    <div x-data="{ addOpen: {{ $errors->has('content') && old('content') !== null ? 'true' : 'false' }} }"
         x-on:open-add-requirement.window="addOpen = true" x-on:keydown.escape.window="addOpen = false">
        <x-form-modal model="addOpen" title="Tambah persyaratan" :action="route('journal.manage.requirements.store', $journal)" submit="Tambah persyaratan" width="max-w-xl">
            <x-textarea size="compact" name="content" label="Persyaratan baru" rows="4" maxlength="1000" required />

            <label class="flex items-center gap-2 text-sm text-ink">
                <input type="checkbox" name="is_required" value="1" @checked(old('content') === null || old('is_required')) class="h-4 w-4 rounded border-control accent-gold">
                Wajib dicentang author
            </label>
        </x-form-modal>
    </div>
</x-layouts.app>