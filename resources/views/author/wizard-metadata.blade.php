{{-- author/wizard-metadata.blade.php
     Langkah 3: Masukkan Metadata. Panel Penulis di atas (dikelola lewat form tersendiri), lalu form metadata.
     Penulis ditempatkan lebih dulu agar mengubah daftar penulis tidak membuang isian metadata. --}}
@php
    $iconBtn = 'inline-flex h-9 w-9 pointer-coarse:h-11 pointer-coarse:w-11 items-center justify-center rounded-md border border-line-strong bg-white text-ink/70 transition hover:bg-sand hover:text-ink disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-white';
@endphp

<x-layouts.app title="Kirim Naskah" heading="Kirim Naskah">
    <x-wizard-stepper :current="3" :journal="$journal" />

    <x-panel id="penulis" title="Penulis" subtitle="Anda otomatis menjadi penulis pertama. Tambahkan co-author sesuai urutan di artikel dan tandai satu penulis korespondensi. Co-author hanya dicatat; mereka tidak menerima email dan tidak memiliki akses ke naskah ini.">
        @error('contributors')
            <p class="border-b border-line bg-bad/5 px-5 py-3 text-xs font-medium text-bad">{{ $message }}</p>
        @enderror

        <ul class="divide-y divide-line">
            @foreach ($contributors as $contributor)
                @php $isSubmitter = $contributor->user_id === $submission->author_id; @endphp
                <li class="px-5 py-4" x-data="{ editing: {{ $errors->hasAny(['author_name', 'email', 'affiliation', 'country', 'orcid']) && old('editing_id') == $contributor->id ? 'true' : 'false' }} }">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-sand text-xs font-bold text-ink/80">{{ $loop->iteration }}</span>
                            <div class="min-w-0 text-sm">
                                <p class="font-semibold text-ink">
                                    {{ $contributor->author_name }}
                                    @if ($isSubmitter) <x-badge tone="neutral">Pengirim</x-badge> @endif
                                    @if ($contributor->is_corresponding) <x-badge tone="gold">Korespondensi</x-badge> @endif
                                </p>
                                <p class="text-ink/80">{{ $contributor->email }}</p>
                                <p class="text-xs text-muted">
                                    {{ collect([$contributor->affiliation, $countries[$contributor->country] ?? null, $contributor->orcid ? 'ORCID '.$contributor->orcid : null])->filter()->implode(' · ') ?: 'Afiliasi belum diisi' }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <form method="POST" action="{{ route('wizard.contributors.move', [$submission, $contributor]) }}">
                                @csrf <input type="hidden" name="direction" value="up">
                                <button type="submit" class="{{ $iconBtn }}" @disabled($loop->first) aria-label="Naikkan">↑</button>
                            </form>
                            <form method="POST" action="{{ route('wizard.contributors.move', [$submission, $contributor]) }}">
                                @csrf <input type="hidden" name="direction" value="down">
                                <button type="submit" class="{{ $iconBtn }}" @disabled($loop->last) aria-label="Turunkan">↓</button>
                            </form>
                            <button type="button" class="{{ $iconBtn }}" x-on:click="editing = ! editing" title="Ubah penulis" aria-label="Ubah penulis">
                                <x-icon name="pen-line" class="h-4 w-4" />
                            </button>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-4 pl-10 text-xs font-semibold">
                        @unless ($contributor->is_corresponding)
                            <form method="POST" action="{{ route('wizard.contributors.corresponding', [$submission, $contributor]) }}">
                                @csrf
                                <button type="submit" class="text-gold-dark hover:underline">Jadikan penulis korespondensi</button>
                            </form>
                        @endunless
                        @unless ($isSubmitter)
                            <form method="POST" action="{{ route('wizard.contributors.destroy', [$submission, $contributor]) }}" data-confirm="Hapus penulis ini?">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-bad hover:underline">Hapus</button>
                            </form>
                        @endunless
                    </div>

                    <form method="POST" action="{{ route('wizard.contributors.update', [$submission, $contributor]) }}" x-show="editing" x-cloak class="mt-4 space-y-4 rounded-lg border border-line-strong bg-cream/60 p-4">
                        @csrf @method('PUT')
                        <input type="hidden" name="editing_id" value="{{ $contributor->id }}">
                        @include('author.partials.contributor-fields', ['contributor' => $contributor, 'countries' => $countries, 'prefix' => 'edit'.$contributor->id])
                        <div class="flex justify-end gap-2">
                            <x-button variant="outline" size="sm" x-on:click="editing = false">Batal</x-button>
                            <x-button type="submit" variant="gold" size="sm">Simpan penulis</x-button>
                        </div>
                    </form>
                </li>
            @endforeach
        </ul>

        <form method="POST" action="{{ route('wizard.contributors.store', $submission) }}" class="space-y-4 border-t border-line p-5">
            @csrf
            <p class="text-sm font-semibold text-ink">Tambah co-author</p>
            @include('author.partials.contributor-fields', ['contributor' => null, 'countries' => $countries, 'prefix' => 'new'])
            <div class="flex justify-end">
                <x-button type="submit" variant="outline" size="sm">Tambah penulis</x-button>
            </div>
        </form>
    </x-panel>

    <div class="h-6"></div>

    <form method="POST" action="{{ route('wizard.metadata.update', $submission) }}">
        @csrf
        @method('PUT')

        <x-panel title="Judul dan abstrak" subtitle="Hanya judul yang wajib untuk menyimpan. Abstrak dan kata kunci wajib diisi sebelum naskah dikirim.">
            <div class="space-y-5 p-5">
                <div class="grid gap-4 md:grid-cols-4">
                    <x-input name="prefix" label="Prefix" :value="$submission->prefix" maxlength="50" hint="Mis. The, A" />
                    <div class="md:col-span-3">
                        <x-input name="title" label="Judul" :value="$submission->title" maxlength="255" required />
                    </div>
                </div>

                <x-input name="subtitle" label="Subjudul" :value="$submission->subtitle" maxlength="255" />

                <x-textarea name="abstract" label="Abstrak" rows="9" :value="$submission->abstract" maxlength="3000"
                            hint="Maksimal 3000 karakter, teks biasa." />

                <x-input name="keywords" label="Kata kunci" :value="$keywords"
                         hint="3 sampai 8 kata kunci, dipisah koma. Contoh: energi surya, desa, mikrohidro." />
                @error('keywords.*')
                    <p class="-mt-3 text-xs font-medium text-bad">{{ $message }}</p>
                @enderror
            </div>
        </x-panel>

        <x-panel class="mt-6" title="Komentar untuk editor" subtitle="Opsional. Tidak ditampilkan kepada reviewer.">
            <div class="p-5">
                <x-textarea name="comments_for_editor" rows="4" :value="$submission->comments_for_editor" maxlength="5000" />
            </div>
        </x-panel>

        <div class="mt-6 flex items-center justify-between">
            <x-button variant="outline" :href="route('wizard.upload', $submission)">Back</x-button>
            <x-button type="submit" variant="gold">Save and Continue</x-button>
        </div>
    </form>
</x-layouts.app>
