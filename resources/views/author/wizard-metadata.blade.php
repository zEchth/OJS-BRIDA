{{-- author/wizard-metadata.blade.php
     Langkah 3: Masukkan Metadata. Panel Penulis di atas (dikelola lewat form tersendiri), lalu form metadata.
     Mengubah daftar penulis memuat ulang halaman. Agar isian metadata yang belum disimpan tidak hilang, form di dalam
     panel Penulis (data-carry-form) ikut mengirim isian #metadata-form dan ContributorController mengembalikannya sebagai
     old input. Meninggalkan halaman dengan isian yang berbeda dari yang tersimpan (data-saved) memunculkan peringatan. --}}
@php
    $iconBtn = 'inline-flex h-9 w-9 pointer-coarse:h-11 pointer-coarse:w-11 items-center justify-center rounded-md border border-line-strong bg-white text-ink-soft transition hover:bg-sand hover:text-ink disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-white';
    $saved   = [...$submission->only(\App\Http\Requests\Author\UpdateMetadataRequest::FIELDS), 'keywords' => $submission->keywords ?? []];
@endphp

<x-layouts.app title="Kirim Naskah" heading="Kirim Naskah">
    <x-wizard-stepper :current="3" :journal="$journal" />

    <x-panel id="penulis" data-carry-form="metadata-form" x-data="{ addOpen: {{ $errors->hasAny(['author_name', 'email', 'affiliation', 'country', 'orcid']) && old('editing_id') === null ? 'true' : 'false' }} }" x-on:keydown.escape.window="addOpen = false" title="Penulis" subtitle="Anda otomatis menjadi penulis pertama. Tambahkan co-author sesuai urutan di artikel dan tandai satu penulis korespondensi. Co-author hanya dicatat; mereka tidak menerima email dan tidak memiliki akses ke naskah ini.">
        <x-slot:actions>
            <x-button type="button" variant="gold" x-on:click="addOpen = true">Tambah contributor</x-button>
        </x-slot:actions>

        @error('contributors')
            <p class="border-b border-line bg-bad/5 px-5 py-3 text-xs font-medium text-bad">{{ $message }}</p>
        @enderror

        <ul class="divide-y divide-line" x-data="reorderList()">
            @foreach ($contributors as $contributor)
                @php $isSubmitter = $contributor->user_id === $submission->author_id; @endphp
                <li class="bg-white px-5 py-4" data-reorder-item data-reorder-title="{{ $contributor->author_name }}" data-move-url="{{ route('wizard.contributors.move', [$submission, $contributor]) }}" x-data="{ editing: {{ $errors->hasAny(['author_name', 'email', 'affiliation', 'country', 'orcid']) && old('editing_id') == $contributor->id ? 'true' : 'false' }} }" x-on:keydown.escape.window="editing = false">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-3">
                            <x-reorder-handle :label="$contributor->author_name" />
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-sand text-xs font-bold text-ink-soft" data-reorder-number>{{ $loop->iteration }}</span>
                            <div class="min-w-0 text-sm">
                                <p class="font-semibold text-ink">
                                    {{ $contributor->author_name }}
                                    @if ($isSubmitter) <x-badge tone="neutral">Pengirim</x-badge> @endif
                                    @if ($contributor->is_corresponding) <x-badge tone="gold">Korespondensi</x-badge> @endif
                                </p>
                                <p class="text-ink-soft">{{ $contributor->email }}</p>
                                <p class="text-xs text-muted">
                                    {{ collect([$contributor->affiliation, $countries[$contributor->country] ?? null, $contributor->orcid ? 'ORCID '.$contributor->orcid : null])->filter()->implode(' · ') ?: 'Afiliasi belum diisi' }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <button type="button" class="{{ $iconBtn }}" x-on:click="editing = true" title="Ubah contributor" aria-label="Ubah contributor">
                                <x-icon name="pen-line" class="h-4 w-4" />
                            </button>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-4 pl-21 text-xs font-semibold">
                        @unless ($contributor->is_corresponding)
                            <form method="POST" action="{{ route('wizard.contributors.corresponding', [$submission, $contributor]) }}">
                                @csrf
                                <button type="submit" class="text-gold-dark hover:underline">Jadikan penulis korespondensi</button>
                            </form>
                        @endunless
                        @unless ($isSubmitter)
                            <form method="POST" action="{{ route('wizard.contributors.destroy', [$submission, $contributor]) }}" data-confirm="Hapus penulis ini?">
                                @csrf @method('DELETE')
                                <x-button type="submit" variant="outline" size="icon" :spin="false" title="Hapus penulis" aria-label="Hapus penulis {{ $contributor->author_name }}">
                                    <x-icon name="trash" class="h-4 w-4 text-bad" />
                                </x-button>
                            </form>
                        @endunless
                    </div>

                    <x-form-modal model="editing" title="Ubah contributor" method="PUT" width="max-w-2xl" submit="Simpan contributor"
                                  :action="route('wizard.contributors.update', [$submission, $contributor])">
                        <input type="hidden" name="editing_id" value="{{ $contributor->id }}">
                        @include('author.partials.contributor-fields', ['contributor' => $contributor, 'countries' => $countries, 'prefix' => 'edit'.$contributor->id])
                    </x-form-modal>
                </li>
            @endforeach
        </ul>

        <div x-show="addOpen" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="add-contributor-title">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="addOpen" x-transition.opacity.duration.150ms x-on:click="addOpen = false" aria-hidden="true"></div>

            <form method="POST" action="{{ route('wizard.contributors.store', $submission) }}"
                  x-show="addOpen" x-transition.duration.150ms
                  class="relative flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-xl border border-line-strong bg-white shadow-pop">
                @csrf

                <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                    <h2 id="add-contributor-title" class="text-sm font-bold tracking-tight text-ink">Tambah contributor</h2>
                    <button type="button" class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-ink" x-on:click="addOpen = false" aria-label="Tutup"><x-icon name="x" class="h-5 w-5" /></button>
                </header>

                <div class="overflow-y-auto px-5 py-4">
                    @include('author.partials.contributor-fields', ['contributor' => null, 'countries' => $countries, 'prefix' => 'new'])
                </div>

                <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
                    <x-button type="button" variant="outline" x-on:click="addOpen = false">Batal</x-button>
                    <x-button type="submit" variant="gold">Tambah contributor</x-button>
                </footer>
            </form>
        </div>
    </x-panel>

    <div class="h-6"></div>

    <form id="metadata-form" method="POST" action="{{ route('wizard.metadata.update', $submission) }}" data-saved="{{ json_encode($saved) }}">
        @csrf
        @method('PUT')

        <x-panel title="Judul dan abstrak" subtitle="Hanya judul yang wajib untuk menyimpan. Abstrak dan kata kunci wajib diisi sebelum naskah dikirim.">
            <div class="space-y-5 p-panel">
                <div class="grid gap-4 md:grid-cols-4">
                    <x-input size="compact" name="prefix" label="Prefix" :value="$submission->prefix" maxlength="50" hint="Mis. The, A" />
                    <div class="md:col-span-3">
                        <x-input size="compact" name="title" label="Judul" :value="$submission->title" maxlength="255" required />
                    </div>
                </div>

                <x-input size="compact" name="subtitle" label="Subjudul" :value="$submission->subtitle" maxlength="255" />

                <x-textarea size="compact" name="abstract" label="Abstrak" rows="9" :value="$submission->abstract" maxlength="3000"
                            hint="Maksimal 3000 karakter, teks biasa." />

                @php
                    // Bila ada old input metadata, kata kunci yang tidak ikut terkirim berarti semuanya sudah dihapus
                    $tagSource    = array_key_exists('title', session()->getOldInput()) ? old('keywords', []) : $keywords;
                    $initialTags  = is_array($tagSource)
                        ? array_filter($tagSource, 'is_string')
                        : array_filter(array_map('trim', explode(',', (string) $tagSource)));
                @endphp
                <x-tag-input name="keywords" label="Kata kunci" :tags="$initialTags" :max="\App\Http\Requests\Author\UpdateMetadataRequest::MAX_KEYWORDS"
                             hint="Ketik satu kata kunci lalu tekan Enter. Isi 3 sampai 8 kata kunci. Klik x untuk menghapus." />
            </div>
        </x-panel>

        <x-panel class="mt-stack" title="Komentar untuk editor" subtitle="Opsional. Tidak ditampilkan kepada reviewer.">
            <div class="p-panel">
                <x-textarea size="compact" name="comments_for_editor" rows="4" :value="$submission->comments_for_editor" maxlength="5000" />
            </div>
        </x-panel>

        <div class="mt-6 flex items-center justify-between">
            <x-button variant="outline" :href="route('wizard.upload', $submission)">Back</x-button>
            <x-button type="submit" variant="gold">Save and Continue</x-button>
        </div>
    </form>
</x-layouts.app>
