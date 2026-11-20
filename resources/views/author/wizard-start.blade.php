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
                <div class="p-panel">
                    <x-dropdown-field name="journal_id" label="Jurnal" placeholder="Pilih jurnal"
                                      :options="$journals->mapWithKeys(fn ($journal) => [$journal->id => $journal->name.($journal->abbreviation ? ' ('.$journal->abbreviation.')' : '')])->all()"
                                      :value="old('journal_id', $submission?->journal_id ?? ($journals->count() === 1 ? $journals->first()->id : null))"
                                      x-model="journalId" x-on:change="pickJournal($event.target.value)" :disabled="$locked" required />
                </div>
            </x-panel>

            <x-panel class="mt-stack" title="Seksi dan jenis naskah" subtitle="Menentukan persyaratan dan template yang ditampilkan pada langkah berikutnya.">
                <div class="grid gap-4 p-panel md:grid-cols-2" x-show="journal" x-cloak>
                    <x-dropdown-field name="section_id" label="Seksi" placeholder="Pilih seksi" items="journal?.sections ?? []" x-model="sectionId" required />
                    <x-dropdown-field name="manuscript_type_id" label="Jenis naskah" placeholder="Pilih jenis naskah" items="journal?.types ?? []" x-model="typeId" required />
                </div>
                <p class="p-5 text-sm text-muted" x-show="! journal">Pilih jurnal terlebih dahulu.</p>
            </x-panel>

            <div class="mt-6 flex items-center justify-between">
                <x-button variant="outline" :href="route('submissions.index')">Batal</x-button>
                <x-button type="submit" variant="gold" x-bind:disabled="! journal || ! sectionId || ! typeId">Save and Continue</x-button>
            </div>
        </form>
    @endif
</x-layouts.app>
