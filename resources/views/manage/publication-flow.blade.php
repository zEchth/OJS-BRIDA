<x-layouts.app title="Alur Publikasi" heading="Atur Jurnal">
    <x-content-tabs :journal="$journal" active="flow" />

    @php
        $showFlow = session()->hasOldInput() ? (bool) old('show_publication_flow') : (bool) $journal->show_publication_flow;
        $initial  = old('steps', $steps);
        $colors   = collect(\App\Models\PublicationFlowStep::COLORS)->map(fn ($c) => $c['class'])->all();
        $colorLabels = collect(\App\Models\PublicationFlowStep::COLORS)->map(fn ($c) => $c['label'])->all();
    @endphp

    <div class="space-y-6"
         x-data="{
            steps: @js(array_values($initial)),
            icons: @js($iconSvgs),
            iconLabels: @js(\App\Models\PublicationFlowStep::ICONS),
            colors: @js($colors),
            colorLabels: @js($colorLabels),
            max: {{ \App\Models\PublicationFlowStep::MAX_STEPS }},
            modalOpen: false,
            resetOpen: false,
            editing: null,
            isNew: false,
            draft: { title: '', description: '', icon: 'file-text', color: 'gold' },
            draftError: '',
            add() {
                if (this.steps.length >= this.max) return;
                this.steps.push({ title: '', description: '', icon: 'file-text', color: 'gold' });
                this.edit(this.steps.length - 1, true);
            },
            edit(i, fresh = false) {
                this.editing = i;
                this.isNew = fresh;
                this.draft = { ...this.steps[i] };
                this.draftError = '';
                this.modalOpen = true;
            },
            apply() {
                if (! this.draft.title.trim()) { this.draftError = 'Judul langkah wajib diisi.'; return; }
                this.steps[this.editing] = { ...this.draft, title: this.draft.title.trim() };
                this.modalOpen = false;
            },
            cancel() {
                if (this.isNew && this.editing !== null) this.steps.splice(this.editing, 1);
                this.modalOpen = false;
            },
            askRemove(i) {
                if (this.steps.length <= 1) return;
                const title = this.steps[i].title || 'ini';
                const proceed = () => this.steps.splice(i, 1);
                window.dispatchEvent(new CustomEvent('confirm-request', { detail: {
                    message: 'Hapus langkah ' + (i + 1) + ' (' + title + ')? Perubahan baru tersimpan setelah Anda menekan Simpan alur.',
                    title: 'Hapus langkah', okLabel: 'Ya, hapus', tone: 'danger', proceed,
                } }));
            },
            move(i, d) { const j = i + d; if (j < 0 || j >= this.steps.length) return; [this.steps[i], this.steps[j]] = [this.steps[j], this.steps[i]]; },
         }" x-on:keydown.escape.window="if (modalOpen) cancel(); resetOpen = false">
        <form method="POST" action="{{ route('journal.manage.flow.update', $journal) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <x-panel title="Langkah alur" subtitle="Tampil sebagai diagram di beranda jurnal. Minimal 1 dan maksimal 8 langkah.">
                <div class="space-y-3 p-panel">
                    @if ($errors->has('steps') || $errors->has('steps.*'))
                        <ul class="space-y-1 text-xs font-medium text-bad">
                            @foreach (collect($errors->get('steps'))->merge(collect($errors->get('steps.*'))->flatten())->unique() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <ol class="space-y-2">
                        <template x-for="(step, i) in steps" :key="i">
                            <li class="flex flex-wrap items-center gap-2 rounded-lg border border-line-strong bg-cream/50 px-4 py-2.5">
                                <input type="hidden" :name="'steps[' + i + '][title]'" :value="step.title">
                                <input type="hidden" :name="'steps[' + i + '][description]'" :value="step.description">
                                <input type="hidden" :name="'steps[' + i + '][icon]'" :value="step.icon">
                                <input type="hidden" :name="'steps[' + i + '][color]'" :value="step.color">

                                <p class="min-w-0 flex-1 basis-48 truncate text-sm">
                                    <span class="font-bold text-gold-dark" x-text="'Langkah ' + (i + 1)"></span>
                                    <span class="ml-2 font-semibold text-ink" x-text="step.title"></span>
                                </p>

                                <div class="flex items-center gap-1">
                                    <button type="button" @click="edit(i)" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-line-strong bg-white text-ink-soft transition hover:bg-sand hover:text-ink" title="Ubah langkah" aria-label="Ubah langkah">
                                        <x-icon name="pen-line" class="h-4 w-4" />
                                    </button>
                                    <button type="button" @click="move(i, -1)" :disabled="i === 0" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-line-strong bg-white text-ink-soft transition hover:bg-sand disabled:opacity-40" title="Naikkan" aria-label="Naikkan langkah">↑</button>
                                    <button type="button" @click="move(i, 1)" :disabled="i === steps.length - 1" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-line-strong bg-white text-ink-soft transition hover:bg-sand disabled:opacity-40" title="Turunkan" aria-label="Turunkan langkah">↓</button>
                                    <button type="button" @click="askRemove(i)" :disabled="steps.length <= 1" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-line-strong bg-white text-bad transition hover:bg-bad-soft disabled:opacity-40" title="Hapus langkah" aria-label="Hapus langkah">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </div>
                            </li>
                        </template>
                    </ol>

                    <button type="button" @click="add()" :disabled="steps.length >= max" class="flex w-full items-center justify-center gap-2 rounded-md border border-dashed border-line-strong px-4 py-2.5 text-sm font-semibold text-ink-soft transition hover:border-gold hover:text-ink disabled:opacity-40">
                        + Tambah langkah <span class="text-xs font-normal text-muted" x-text="'(' + steps.length + '/' + max + ')'"></span>
                    </button>
                </div>
            </x-panel>

            <x-panel title="Pratinjau">
                <div class="p-panel">
                    <ol class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <template x-for="(step, i) in steps" :key="i">
                            <li class="rounded-xl bg-cream p-4">
                                <div class="flex items-center gap-3">
                                    <span class="relative flex size-7 shrink-0 items-center justify-center rounded-full text-white shadow-sm" :class="colors[step.color]">
                                        <span x-html="icons[step.icon]"></span>
                                        <span class="absolute -right-1.5 -top-1.5 flex size-3.5 items-center justify-center rounded-full bg-white text-3xs font-bold text-ink ring-1 ring-line-strong" x-text="i + 1"></span>
                                    </span>
                                    <h3 class="text-base font-bold leading-tight text-ink" x-text="step.title || 'Judul langkah'"></h3>
                                </div>
                                <p class="mt-3 text-compact leading-relaxed text-ink-soft" x-show="step.description" x-text="step.description"></p>
                            </li>
                        </template>
                    </ol>
                </div>
            </x-panel>

            <x-panel title="Tampilan">
                <div class="flex flex-wrap items-center justify-between gap-4 p-panel">
                    <x-toggle name="show_publication_flow" value="1" :checked="$showFlow" label="Tampilkan diagram di beranda jurnal" description="Matikan bila jurnal tidak membutuhkan bagian ini." />
                    <x-button type="submit" variant="gold">Simpan alur</x-button>
                </div>
            </x-panel>
        </form>

        <x-panel title="Kembalikan ke bawaan">
            <x-slot:actions>
                <x-button type="button" variant="danger" size="sm" x-on:click="resetOpen = true">Kembalikan ke bawaan</x-button>
            </x-slot:actions>
        </x-panel>

        <x-form-modal model="resetOpen" title="Kembalikan ke bawaan" :action="route('journal.manage.flow.reset', $journal)" submit="Kembalikan ke bawaan" variant="danger">
            <p class="text-sm text-ink-soft">Mengganti semua langkah dengan alur awal: Pengajuan, Review, Revisi, Publikasi. Langkah yang sudah Anda atur akan diganti.</p>
        </x-form-modal>

        <div x-show="modalOpen" x-cloak class="fixed inset-0 m-0! z-[70] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="flow-modal-title">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="modalOpen" x-transition.opacity.duration.150ms x-on:click="cancel()" aria-hidden="true"></div>

            <div x-show="modalOpen" x-transition.duration.150ms class="relative flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-xl border border-line-strong bg-white shadow-pop">
                <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                    <h2 id="flow-modal-title" class="text-sm font-bold tracking-tight text-ink" x-text="isNew ? 'Tambah langkah' : 'Ubah langkah ' + (editing + 1)"></h2>
                    <button type="button" class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-ink" x-on:click="cancel()" aria-label="Tutup"><x-icon name="x" class="h-5 w-5" /></button>
                </header>

                <div class="space-y-4 overflow-y-auto px-5 py-4">
                    <div>
                        <label for="flow-title" class="mb-1 block text-xs font-semibold text-ink">Judul</label>
                        <input id="flow-title" type="text" x-model="draft.title" maxlength="80" x-on:keydown.enter.prevent="apply()" class="w-full rounded-md border border-control bg-white px-3 py-2 text-sm focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold/20">
                        <p x-show="draftError" x-text="draftError" class="mt-1 text-xs font-medium text-bad" role="alert"></p>
                    </div>
                    <div>
                        <label for="flow-description" class="mb-1 block text-xs font-semibold text-ink">Deskripsi singkat</label>
                        <textarea id="flow-description" x-model="draft.description" maxlength="300" rows="3" x-data="{ fit() { const el = this.$el; if (! el.offsetWidth) return; el.style.height = 'auto'; el.style.height = (el.scrollHeight + el.offsetHeight - el.clientHeight) + 'px'; el.style.overflowY = el.scrollHeight > el.clientHeight + 1 ? 'auto' : 'hidden'; } }" x-init="fit(); new ResizeObserver(() => { if ($el.offsetWidth !== $el._w) { $el._w = $el.offsetWidth; fit(); } }).observe($el)" x-on:input.passive="fit()" class="w-full resize-none overflow-hidden max-h-96 rounded-md border border-control bg-white px-3 py-2 text-sm focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold/20"></textarea>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="flow-icon" class="mb-1 block text-xs font-semibold text-ink">Ikon</label>
                            <select id="flow-icon" x-model="draft.icon" class="w-full rounded-md border border-control bg-white px-3 py-2 text-sm focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold/20">
                                <template x-for="(label, key) in iconLabels" :key="key"><option :value="key" x-text="label" :selected="key === draft.icon"></option></template>
                            </select>
                        </div>
                        <div>
                            <label for="flow-color" class="mb-1 block text-xs font-semibold text-ink">Warna</label>
                            <select id="flow-color" x-model="draft.color" class="w-full rounded-md border border-control bg-white px-3 py-2 text-sm focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold/20">
                                <template x-for="(label, key) in colorLabels" :key="key"><option :value="key" x-text="label" :selected="key === draft.color"></option></template>
                            </select>
                        </div>
                    </div>
                </div>

                <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
                    <x-button type="button" variant="outline" x-on:click="cancel()">Batal</x-button>
                    <x-button type="button" variant="gold" x-on:click="apply()">Terapkan</x-button>
                </footer>
            </div>
        </div>
    </div>
</x-layouts.app>
