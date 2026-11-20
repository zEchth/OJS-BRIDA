{{-- author/wizard-requirements.blade.php
     Langkah 1: Persyaratan. Tombol lanjut aktif bila semua butir wajib dan lisensi jurnal (bila ditetapkan) dicentang
     (diperiksa ulang di server). --}}
@php
    $requiredIds = $requirements->where('is_required', true)->pluck('id')->map(fn ($id) => (string) $id)->values()->all();
    $initial     = old('agreed', $requirements->filter(fn ($r) => in_array($r->content, $agreedContents, true))->pluck('id')->all());
    $licenseName   = $journal->licenseName();
    $heldByJournal = $journal->copyright_holder === \App\Models\Journal::COPYRIGHT_JOURNAL;
    $licenseInit = session()->hasOldInput() ? (bool) old('agree_license') : $licenseAgreed;
@endphp

<x-layouts.app title="Kirim Naskah" heading="Kirim Naskah">
    <x-wizard-stepper :current="1" :journal="$journal" />

    <form method="POST" action="{{ route('wizard.requirements.agree', $submission) }}"
          x-data="{
              required: @js($requiredIds),
              agreed: @js(array_map('strval', $initial)),
              needsLicense: @js((bool) $licenseName),
              license: @js($licenseInit),
              get ready() { return this.required.every(id => this.agreed.includes(id)) && (! this.needsLicense || this.license) },
          }">
        @csrf

        <x-panel title="Persyaratan pengiriman"
                 subtitle="Centang setiap butir untuk menyatakan naskah Anda memenuhinya. Butir bertanda Wajib harus dicentang sebelum melanjutkan.">
            @if ($requirements->isEmpty())
                <p class="p-5 text-sm text-muted">Jurnal ini tidak memiliki persyaratan tambahan. Anda dapat langsung melanjutkan.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($requirements as $requirement)
                        <li class="flex items-start justify-between gap-4 px-5 py-4">
                            <x-checkbox name="agreed[]" :value="$requirement->id" x-model="agreed"
                                        :label="$requirement->content" />
                            @if ($requirement->is_required)
                                <x-badge tone="gold">Wajib</x-badge>
                            @else
                                <x-badge tone="neutral">Opsional</x-badge>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            @error('agreed')
                <p class="border-t border-line px-5 py-3 text-xs font-medium text-bad">{{ $message }}</p>
            @enderror
        </x-panel>

        @if ($licenseName)
            <x-panel class="mt-stack" title="Lisensi dan hak cipta"
                     :subtitle="$heldByJournal
                         ? 'Bila diterbitkan, hak cipta artikel dipegang '.$journal->name.'. Dengan lisensi ini, pembaca boleh memakai artikel sesuai ketentuannya.'
                         : 'Hak cipta artikel tetap milik penulis. Dengan lisensi ini, penulis mengizinkan pembaca memakai artikel sesuai ketentuannya.'">
                <div class="flex items-start justify-between gap-4 px-5 py-4">
                    <div>
                        <x-checkbox name="agree_license" value="1" x-model="license"
                                    :label="'Saya setuju bila naskah ini diterbitkan, artikelnya dirilis di bawah lisensi '.$licenseName.($heldByJournal ? ' dengan hak cipta dipegang '.$journal->name : '').'.'" />
                        <p class="mt-1 pl-8 text-xs text-muted">
                            <a href="{{ $journal->license_url }}" target="_blank" rel="noopener license" class="font-semibold text-info hover:underline">Baca ketentuan {{ $licenseName }}</a>
                        </p>
                    </div>
                    <x-badge tone="gold">Wajib</x-badge>
                </div>
                @error('agree_license')
                    <p class="border-t border-line px-5 py-3 text-xs font-medium text-bad">{{ $message }}</p>
                @enderror
            </x-panel>
        @endif

        @if ($templates->isNotEmpty())
            <x-panel class="mt-stack" title="Template manuskrip" subtitle="Gunakan template berikut agar format naskah sesuai.">
                <ul class="divide-y divide-line">
                    @foreach ($templates as $template)
                        <li class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                            <span>
                                <span class="font-semibold text-ink">{{ $template->label }}</span>
                                <span class="block text-xs text-muted">{{ $template->sourceLabel() }}</span>
                            </span>
                            <x-button variant="outline" size="sm" :href="$template->publicUrl($journal)" :target="$template->isLink() ? '_blank' : null" :rel="$template->isLink() ? 'noopener noreferrer' : null">{{ $template->isLink() ? 'Buka tautan' : 'Unduh' }}</x-button>
                        </li>
                    @endforeach
                </ul>
            </x-panel>
        @endif

        <div class="mt-6 flex items-center justify-between">
            <x-button variant="outline" :href="route('wizard.edit', $submission)">Back</x-button>
            <x-button type="submit" variant="gold" x-bind:disabled="! ready">Save and Continue</x-button>
        </div>
    </form>
</x-layouts.app>
