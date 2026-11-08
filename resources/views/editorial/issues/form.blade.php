{{-- editorial/issues/form.blade.php -- Buat atau ubah edisi. --}}
@php $editing = $issue->exists; @endphp
<x-layouts.app :title="$editing ? 'Ubah Edisi' : 'Edisi Baru'" :heading="$editing ? 'Ubah '.$issue->label() : 'Edisi Baru'">
    <x-slot:actions>
        <x-button variant="outline" size="sm" :href="route('journal.editorial.issues.index', $journal)">&larr; Edisi</x-button>
    </x-slot:actions>

    <x-panel :title="$editing ? 'Data edisi' : 'Edisi baru'" icon="book-open" subtitle="Edisi baru berstatus draf. Volume, nomor, dan tahun harus unik dalam jurnal ini, termasuk terhadap edisi yang diarsipkan (pulihkan dari filter Diarsipkan bila perlu).">
        <form method="POST" action="{{ $editing ? route('journal.editorial.issues.update', [$journal, $issue]) : route('journal.editorial.issues.store', $journal) }}" class="space-y-4 p-5">
            @csrf
            @if ($editing) @method('PUT') @endif

            <div class="grid gap-3 sm:grid-cols-3">
                <x-input size="compact" name="volume" label="Volume" required :value="old('volume', $issue->volume)" />
                <x-input size="compact" name="number" label="Nomor" required :value="old('number', $issue->number)" />
                <x-input size="compact" type="number" name="year" label="Tahun" required :value="old('year', $issue->year)" />
            </div>
            <x-input size="compact" name="title" label="Judul edisi (opsional)" :value="old('title', $issue->title)" hint="Mis. edisi tematik." />
            <x-textarea size="compact" name="description" label="Deskripsi (opsional)" rows="3" maxlength="5000" :value="old('description', $issue->description)" />

            <div class="flex items-center gap-3">
                <x-button type="submit" variant="gold" size="sm">{{ $editing ? 'Simpan perubahan' : 'Buat edisi' }}</x-button>
                <a href="{{ route('journal.editorial.issues.index', $journal) }}" class="text-xs font-semibold text-muted hover:text-ink">Batal</a>
            </div>
        </form>
    </x-panel>
</x-layouts.app>
