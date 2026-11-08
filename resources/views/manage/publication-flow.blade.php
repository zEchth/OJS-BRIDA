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
            add() { if (this.steps.length < this.max) this.steps.push({ title: '', description: '', icon: 'file-text', color: 'gold' }); },
            remove(i) { if (this.steps.length > 1) this.steps.splice(i, 1); },
            move(i, d) { const j = i + d; if (j < 0 || j >= this.steps.length) return; [this.steps[i], this.steps[j]] = [this.steps[j], this.steps[i]]; },
         }">
        <form method="POST" action="{{ route('journal.manage.flow.update', $journal) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <x-panel title="Langkah alur" subtitle="Tampil sebagai diagram di beranda jurnal. Minimal 1 dan maksimal 8 langkah.">
                <div class="space-y-4 p-5">
                    @error('steps')
                        <p class="text-xs font-medium text-bad">{{ $message }}</p>
                    @enderror

                    <template x-for="(step, i) in steps" :key="i">
                        <div class="rounded-lg border border-line-strong bg-cream/50 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-bold uppercase tracking-wide text-gold-dark" x-text="'Langkah ' + (i + 1)"></p>
                                <div class="flex gap-1">
                                    <button type="button" @click="move(i, -1)" :disabled="i === 0" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-line-strong bg-white text-ink/70 hover:bg-sand disabled:opacity-40" aria-label="Naikkan langkah">↑</button>
                                    <button type="button" @click="move(i, 1)" :disabled="i === steps.length - 1" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-line-strong bg-white text-ink/70 hover:bg-sand disabled:opacity-40" aria-label="Turunkan langkah">↓</button>
                                    <button type="button" @click="remove(i)" :disabled="steps.length <= 1" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-line-strong bg-white text-ink/70 hover:bg-bad-soft hover:text-bad disabled:opacity-40" aria-label="Hapus langkah">✕</button>
                                </div>
                            </div>

                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-semibold text-ink">Judul</label>
                                    <input type="text" :name="'steps[' + i + '][title]'" x-model="step.title" maxlength="80" required class="w-full rounded-md border border-control bg-white px-3 py-2 text-sm focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold/20">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-semibold text-ink">Deskripsi singkat</label>
                                    <textarea :name="'steps[' + i + '][description]'" x-model="step.description" maxlength="300" rows="2" class="w-full rounded-md border border-control bg-white px-3 py-2 text-sm focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold/20"></textarea>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-ink">Ikon</label>
                                    <select :name="'steps[' + i + '][icon]'" x-model="step.icon" class="w-full rounded-md border border-control bg-white px-3 py-2 text-sm focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold/20">
                                        <template x-for="(label, key) in iconLabels" :key="key"><option :value="key" x-text="label" :selected="key === step.icon"></option></template>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-ink">Warna</label>
                                    <select :name="'steps[' + i + '][color]'" x-model="step.color" class="w-full rounded-md border border-control bg-white px-3 py-2 text-sm focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold/20">
                                        <template x-for="(label, key) in colorLabels" :key="key"><option :value="key" x-text="label" :selected="key === step.color"></option></template>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </template>

                    <button type="button" @click="add()" :disabled="steps.length >= max" class="inline-flex items-center gap-2 rounded-md border border-dashed border-line-strong px-4 py-2 text-sm font-semibold text-ink/80 hover:border-gold hover:text-ink disabled:opacity-40">
                        + Tambah langkah <span class="text-xs font-normal text-muted" x-text="'(' + steps.length + '/' + max + ')'"></span>
                    </button>
                </div>
            </x-panel>

            <x-panel title="Pratinjau" subtitle="Tampilan di beranda jurnal (diperbarui langsung saat Anda mengedit).">
                <div class="p-5">
                    <ol class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <template x-for="(step, i) in steps" :key="i">
                            <li class="rounded-xl bg-cream p-4">
                                <div class="flex items-center gap-3">
                                    <span class="relative flex size-7 shrink-0 items-center justify-center rounded-full text-white shadow-sm" :class="colors[step.color]">
                                        <span x-html="icons[step.icon]"></span>
                                        <span class="absolute -right-1.5 -top-1.5 flex size-3.5 items-center justify-center rounded-full bg-white text-[9px] font-bold text-ink ring-1 ring-line-strong" x-text="i + 1"></span>
                                    </span>
                                    <h3 class="text-base font-bold leading-tight text-ink" x-text="step.title || 'Judul langkah'"></h3>
                                </div>
                                <p class="mt-3 text-[13px] leading-relaxed text-ink/80" x-show="step.description" x-text="step.description"></p>
                            </li>
                        </template>
                    </ol>
                </div>
            </x-panel>

            <x-panel title="Tampilan">
                <div class="flex flex-wrap items-center justify-between gap-4 p-5">
                    <x-toggle name="show_publication_flow" value="1" :checked="$showFlow" label="Tampilkan diagram di beranda jurnal" description="Matikan bila jurnal tidak membutuhkan bagian ini." />
                    <x-button type="submit" variant="gold">Simpan alur</x-button>
                </div>
            </x-panel>
        </form>

        <x-panel title="Kembalikan ke bawaan">
            <form method="POST" action="{{ route('journal.manage.flow.reset', $journal) }}"
                  data-confirm="Kembalikan alur ke empat langkah bawaan? Langkah yang sudah Anda atur akan diganti."
                  class="flex flex-wrap items-center justify-between gap-4 p-5">
                @csrf
                <p class="max-w-md text-sm text-ink/80">Mengganti semua langkah dengan alur awal: Pengajuan, Review, Revisi, Publikasi.</p>
                <x-button type="submit" variant="danger" size="sm">Kembalikan ke bawaan</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>
