{{-- Kerangka sementara untuk langkah wizard yang belum dibangun. --}}
<x-layouts.app title="Kirim Naskah" heading="Kirim Naskah">
    <x-wizard-stepper :current="$current" :journal="$submission->journal" />

    <x-panel title="Langkah ini segera tersedia">
        <div class="space-y-3 p-5 text-sm text-ink/80">
            <p>Draft <span class="font-semibold">{{ $submission->display_id }}</span> sudah tersimpan. Langkah ini akan tersedia pada pembaruan berikutnya.</p>
        </div>
        <div class="flex justify-between border-t border-line px-5 py-4">
            <x-button variant="outline" :href="$back ?? route('wizard.edit', $submission)">Back</x-button>
        </div>
    </x-panel>
</x-layouts.app>
