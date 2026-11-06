{{-- author/wizard-metadata.blade.php
     Langkah 3: Masukkan Metadata. Panel penulis (tiket berikutnya) memakai halaman yang sama. --}}
<x-layouts.app title="Kirim Naskah" heading="Kirim Naskah">
    <x-wizard-stepper :current="3" :journal="$journal" />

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
