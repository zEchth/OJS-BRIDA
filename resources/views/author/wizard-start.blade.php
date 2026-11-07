{{-- author/wizard-start.blade.php
     Langkah 0: Pilih Jurnal. $submission null = draft baru; terisi = ubah seksi/jenis (jurnal terkunci). --}}
<x-layouts.app title="Kirim Naskah" heading="Kirim Naskah">
    <x-wizard-stepper :current="0" :journal="$submission?->journal" />

    @if ($journals->isEmpty())
        <x-empty-state title="Anda belum bisa mengirim naskah" icon="send">
            Pengiriman naskah memerlukan peran Author yang aktif di sebuah jurnal aktif. Daftarkan peran Author di jurnal pilihan Anda lewat Pengaturan.
            <x-slot:actions>
                <x-button variant="gold" :href="route('settings.roles')">Daftarkan peran Author</x-button>
            </x-slot:actions>
        </x-empty-state>
    @else
        @php
            $locked = $submission !== null;
        @endphp

        <form method="POST"
              action="{{ $locked ? route('wizard.update', $submission) : route('wizard.store') }}"
              x-data="{
                  journals: @js($journalOptions),
                  journalId: @js((string) old('journal_id', $submission?->journal_id ?? (count($journalOptions) === 1 ? $journalOptions[0]['id'] : ''))),
                  sectionId: @js((string) old('section_id', $submission?->section_id)),
                  typeId: @js((string) old('manuscript_type_id', $submission?->manuscript_type_id)),
                  get journal() { return this.journals.find(j => String(j.id) === String(this.journalId)) ?? null },
                  pickJournal(id) { this.journalId = String(id); this.sectionId = ''; this.typeId = ''; },
              }">
            @csrf
            @if ($locked) @method('PUT') @endif

            <x-panel title="Pilih jurnal tujuan" subtitle="{{ $locked ? 'Jurnal tidak dapat diganti setelah draft dibuat. Untuk pindah jurnal, hapus draft lalu mulai yang baru.' : 'Naskah dikirim ke satu jurnal tempat Anda terdaftar sebagai Author.' }}">
                <div class="grid gap-3 p-5 md:grid-cols-2">
                    @foreach ($journals as $journal)
                        <x-radio-card name="journal_id" :value="$journal->id" :label="$journal->name"
                                      :description="$journal->abbreviation"
                                      :checked="(string) old('journal_id', $submission?->journal_id ?? ($journals->count() === 1 ? $journal->id : '')) === (string) $journal->id"
                                      :disabled="$locked"
                                      x-on:change="pickJournal({{ $journal->id }})" />
                    @endforeach
                </div>
                @error('journal_id')
                    <p class="px-5 pb-4 text-xs font-medium text-bad">{{ $message }}</p>
                @enderror
            </x-panel>

            <x-panel class="mt-6" title="Seksi dan jenis naskah" subtitle="Menentukan persyaratan dan template yang ditampilkan pada langkah berikutnya.">
                <div class="grid gap-4 p-5 md:grid-cols-2" x-show="journal" x-cloak>
                    <div>
                        <label for="section_id" class="mb-1.5 block text-sm font-semibold text-ink">Seksi <span class="text-bad">*</span></label>
                        <select id="section_id" name="section_id" x-model="sectionId" required
                                class="block w-full rounded-md border border-control bg-white px-4 py-3 text-sm text-ink shadow-xs focus:border-gold focus:outline-none focus:ring-4 focus:ring-gold/20">
                            <option value="">Pilih seksi</option>
                            <template x-for="section in (journal?.sections ?? [])" :key="section.id">
                                <option :value="section.id" x-text="section.name" :selected="String(section.id) === String(sectionId)"></option>
                            </template>
                        </select>
                        @error('section_id') <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="manuscript_type_id" class="mb-1.5 block text-sm font-semibold text-ink">Jenis naskah <span class="text-bad">*</span></label>
                        <select id="manuscript_type_id" name="manuscript_type_id" x-model="typeId" required
                                class="block w-full rounded-md border border-control bg-white px-4 py-3 text-sm text-ink shadow-xs focus:border-gold focus:outline-none focus:ring-4 focus:ring-gold/20">
                            <option value="">Pilih jenis naskah</option>
                            <template x-for="type in (journal?.types ?? [])" :key="type.id">
                                <option :value="type.id" x-text="type.name" :selected="String(type.id) === String(typeId)"></option>
                            </template>
                        </select>
                        @error('manuscript_type_id') <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="p-5 text-sm text-muted" x-show="! journal">Pilih jurnal terlebih dahulu.</p>
            </x-panel>

            <div class="mt-6 flex items-center justify-between">
                <x-button variant="outline" :href="route('dashboard')">Batal</x-button>
                <x-button type="submit" variant="gold" x-bind:disabled="! journal || ! sectionId || ! typeId">Save and Continue</x-button>
            </div>
        </form>
    @endif
</x-layouts.app>
