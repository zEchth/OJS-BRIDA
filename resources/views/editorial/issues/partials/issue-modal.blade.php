{{-- editorial/issues/partials/issue-modal.blade.php -- Modal buat/ubah edisi (satu modal untuk keduanya).
     Dibuka lewat event window "issue-modal" dengan detail { mode: 'new' } atau { mode: 'edit', action, volume, number, year, title, description }.
     Otomatis terbuka lagi bila validasi gagal. Param: $journal --}}
@php
    $newDefaults = ['volume' => '', 'number' => '', 'year' => (string) now()->year, 'title' => '', 'description' => ''];
    $failedMode  = old('_issue_modal');
    $reopen      = $errors->any() && $failedMode !== null;
    $initial     = $reopen
        ? ['mode' => $failedMode === 'new' ? 'new' : 'edit', 'action' => old('_issue_action', ''), 'form' => array_map(fn ($v) => (string) $v, [
            'volume' => old('volume', ''), 'number' => old('number', ''), 'year' => old('year', ''), 'title' => old('title', ''), 'description' => old('description', ''),
        ])]
        : ['mode' => 'new', 'action' => '', 'form' => $newDefaults];
@endphp

<div x-data="{
        open: @js($reopen),
        mode: @js($initial['mode']),
        action: @js($initial['action']),
        storeAction: @js(route('journal.editorial.issues.store', $journal)),
        newDefaults: @js($newDefaults),
        form: @js($initial['form']),
        show(detail) {
            this.mode = detail.mode;
            this.action = detail.mode === 'edit' ? detail.action : '';
            this.form = detail.mode === 'edit'
                ? { volume: detail.volume, number: detail.number, year: detail.year, title: detail.title, description: detail.description }
                : { ...this.newDefaults };
            this.open = true;
        },
    }"
    x-on:issue-modal.window="show($event.detail)"
    x-on:keydown.escape.window="open = false">
    <div x-show="open" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="issue-modal-title">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="open" x-transition.opacity.duration.150ms x-on:click="open = false" aria-hidden="true"></div>

        <form method="POST" x-bind:action="mode === 'edit' ? action : storeAction"
              x-show="open" x-transition.duration.150ms
              class="relative flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-xl border border-line-strong bg-white shadow-pop">
            @csrf
            <input type="hidden" name="_method" value="PUT" x-bind:disabled="mode !== 'edit'">
            <input type="hidden" name="_issue_modal" x-bind:value="mode">
            <input type="hidden" name="_issue_action" x-bind:value="action">

            <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                <h2 id="issue-modal-title" class="text-sm font-bold tracking-tight text-ink" x-text="mode === 'edit' ? 'Ubah edisi' : 'Edisi baru'"></h2>
                <button type="button" class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-ink" x-on:click="open = false" aria-label="Tutup"><x-icon name="x" class="h-5 w-5" /></button>
            </header>

            <div class="space-y-4 overflow-y-auto px-5 py-4">
                <p class="text-left text-xs text-muted">Edisi baru berstatus draf. Volume, nomor, dan tahun harus unik dalam jurnal ini, termasuk terhadap edisi yang diarsipkan (pulihkan dari filter Diarsipkan bila perlu).</p>
                <div class="grid gap-3 sm:grid-cols-3">
                    <x-input size="compact" name="volume" label="Volume" required x-model="form.volume" />
                    <x-input size="compact" name="number" label="Nomor" required x-model="form.number" />
                    <x-input size="compact" type="number" name="year" label="Tahun" required x-model="form.year" />
                </div>
                <x-input size="compact" name="title" label="Judul edisi (opsional)" hint="Mis. edisi tematik." x-model="form.title" />
                <x-textarea size="compact" name="description" label="Deskripsi (opsional)" rows="3" maxlength="5000" x-model="form.description" />
            </div>

            <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
                <x-button type="button" variant="outline" x-on:click="open = false">Batal</x-button>
                <x-button type="submit" variant="gold"><span x-text="mode === 'edit' ? 'Simpan perubahan' : 'Buat edisi'"></span></x-button>
            </footer>
        </form>
    </div>
</div>
