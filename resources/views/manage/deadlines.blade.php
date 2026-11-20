{{-- manage/deadlines.blade.php --}}
@php
    $actors = [
        'screening'         => 'EIC memeriksa naskah yang baru masuk',
        'editor_assignment' => 'EIC menugaskan Section Editor',
        'reviewer_response' => 'Reviewer menjawab undangan',
        'review'            => 'Reviewer menyelesaikan review',
        'editor_evaluation' => 'Section Editor mengevaluasi dan memberi rekomendasi',
        'eic_decision'      => 'EIC mengambil keputusan',
        'revision'          => 'Author mengirim revisi',
        'revision_check'    => 'Section Editor memeriksa revisi',
        'copyediting'       => 'Copy Editor menyunting naskah',
        'production'        => 'Penyusunan galley dan penerbitan',
    ];

    $fields = [
        'duration_days'               => ['label' => 'Durasi',               'min' => 1, 'max' => 365],
        'reminder_days_before'        => ['label' => 'Ingatkan sebelum',     'min' => 0, 'max' => 60],
        'overdue_reminder_every_days' => ['label' => 'Ulangi bila terlambat', 'min' => 0, 'max' => 60],
        'max_extension_days'          => ['label' => 'Batas perpanjangan',   'min' => 0, 'max' => 365],
    ];

    $inputBase = 'w-20 rounded-md border bg-white px-2 py-2 text-right text-sm tabular-nums text-ink shadow-xs transition duration-200 focus:outline-none focus:ring-4';
    $inputOk   = 'border-control hover:border-ink/60 focus:border-gold focus:ring-gold/20';
    $inputBad  = 'border-bad focus:border-bad focus:ring-bad/15';
@endphp

<x-layouts.app title="Tenggat Tahap" heading="Tenggat Tahap">
    <form method="POST" action="{{ route('journal.manage.deadlines.update', $journal) }}" class="max-w-6xl space-y-6"
          x-data="{ dirty: false }" @input="dirty = true" @change="dirty = true">
        @csrf
        @method('PUT')

        <x-panel title="Batas waktu tiap tahap"
                 subtitle="Dihitung sejak tahap dimulai. Perubahan berlaku untuk tahap yang dimulai setelah disimpan, tenggat naskah yang sedang berjalan tidak berubah.">

            @if ($errors->any())
                <div class="p-5 pb-0">
                    <x-alert type="error" title="Ada isian yang perlu diperbaiki">
                        <ul class="mt-1 list-disc space-y-0.5 pl-5">
                            @foreach (collect($errors->all())->take(5) as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                        @if ($errors->count() > 5)
                            <p class="mt-1 text-xs">dan {{ $errors->count() - 5 }} kesalahan lainnya.</p>
                        @endif
                    </x-alert>
                </div>
            @endif

            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">Tahap</th>
                        <th scope="col" class="px-3 py-3 text-right">Durasi<br><span class="font-medium normal-case tracking-normal text-ink-soft">hari</span></th>
                        <th scope="col" class="px-3 py-3 text-right">Ingatkan sebelum<br><span class="font-medium normal-case tracking-normal text-ink-soft">hari, 0 = tidak</span></th>
                        <th scope="col" class="px-3 py-3 text-right">Ulangi bila terlambat<br><span class="font-medium normal-case tracking-normal text-ink-soft">tiap hari, 0 = tidak</span></th>
                        <th scope="col" class="px-3 py-3 text-right">Batas perpanjangan<br><span class="font-medium normal-case tracking-normal text-ink-soft">hari, kosong = bebas</span></th>
                        <th scope="col" class="px-5 py-3 text-center">Aktif</th>
                    </tr>
                </x-slot:head>

                @foreach ($stages as $stage)
                    @php
                        $row  = $rows->get($stage->value);
                        $key  = 'deadlines.'.$stage->value;
                        $name = 'deadlines['.$stage->value.']';

                        $values = [
                            'duration_days'               => old("$key.duration_days", $row->duration_days ?? $stage->defaultDays()),
                            'reminder_days_before'        => old("$key.reminder_days_before", $row->reminder_days_before ?? 3),
                            'overdue_reminder_every_days' => old("$key.overdue_reminder_every_days", $row->overdue_reminder_every_days ?? 2),
                            'max_extension_days'          => old("$key.max_extension_days", $row ? $row->max_extension_days : 14),
                        ];
                        $active = session()->hasOldInput() ? (bool) old("$key.is_active") : ($row ? (bool) $row->is_active : true);
                    @endphp
                    <tr x-data="{ active: @js($active) }">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-sand text-xs font-bold tabular-nums text-ink ring-1 ring-inset ring-line" aria-hidden="true">{{ $loop->iteration }}</span>
                                <div class="min-w-0">
                                    <p class="font-semibold text-ink">{{ $stage->label() }}</p>
                                    <p class="text-xs text-ink-soft">{{ $actors[$stage->value] ?? '' }}</p>
                                </div>
                            </div>
                        </td>

                        @foreach ($fields as $field => $range)
                            <td class="px-3 py-3 text-right transition-opacity duration-200" :class="active ? '' : 'opacity-50'">
                                <input type="number" inputmode="numeric" min="{{ $range['min'] }}" max="{{ $range['max'] }}"
                                       name="{{ $name }}[{{ $field }}]" value="{{ $values[$field] }}"
                                       aria-label="{{ $stage->label() }}: {{ $range['label'] }}"
                                       class="{{ $inputBase }} {{ $errors->has("$key.$field") ? $inputBad : $inputOk }}">
                            </td>
                        @endforeach

                        <td class="px-5 py-3 text-center">
                            <div class="flex justify-center">
                                <x-toggle name="{{ $name }}[is_active]" value="1" :checked="$active" x-model="active"
                                          aria-label="Aktifkan tenggat {{ $stage->label() }}" />
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </x-panel>

        <x-form-bar note="Tahap yang dinonaktifkan berjalan tanpa tenggat dan pengingat otomatis.">
            <x-button type="submit" variant="gold">Simpan tenggat</x-button>
        </x-form-bar>
    </form>
</x-layouts.app>
