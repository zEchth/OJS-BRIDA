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

    $input = 'w-20 rounded-md border bg-white px-2 py-1.5 text-right text-sm text-ink focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold/30';
@endphp

<x-layouts.app title="Tenggat Tahap" heading="Tenggat Tahap">
    <form method="POST" action="{{ route('journal.manage.deadlines.update', $journal) }}" class="max-w-6xl">
        @csrf
        @method('PUT')

        <x-panel title="Batas waktu tiap tahap"
                 subtitle="Dihitung sejak tahap dimulai. Perubahan berlaku untuk tahap yang dimulai setelah disimpan, tenggat naskah yang sedang berjalan tidak berubah.">

            @if ($errors->any())
                <div class="border-b border-line bg-bad-soft px-5 py-3 text-sm text-bad">
                    <ul class="list-inside list-disc space-y-0.5">
                        @foreach (collect($errors->all())->take(5) as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-sand text-[11px] font-bold uppercase tracking-wide text-ink/80">
                        <tr>
                            <th class="px-5 py-3">Tahap</th>
                            <th class="px-3 py-3 text-right">Durasi<br><span class="font-medium normal-case tracking-normal text-muted">hari</span></th>
                            <th class="px-3 py-3 text-right">Ingatkan sebelum<br><span class="font-medium normal-case tracking-normal text-muted">hari, 0 = tidak</span></th>
                            <th class="px-3 py-3 text-right">Ulangi bila terlambat<br><span class="font-medium normal-case tracking-normal text-muted">tiap hari, 0 = tidak</span></th>
                            <th class="px-3 py-3 text-right">Batas perpanjangan<br><span class="font-medium normal-case tracking-normal text-muted">hari, kosong = bebas</span></th>
                            <th class="px-5 py-3 text-center">Aktif</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($stages as $stage)
                            @php
                                $row = $rows->get($stage->value);
                                $key = 'deadlines.'.$stage->value;
                                $name = 'deadlines['.$stage->value.']';

                                $duration = old("$key.duration_days", $row->duration_days ?? $stage->defaultDays());
                                $before   = old("$key.reminder_days_before", $row->reminder_days_before ?? 3);
                                $overdue  = old("$key.overdue_reminder_every_days", $row->overdue_reminder_every_days ?? 2);
                                $extend   = old("$key.max_extension_days", $row ? $row->max_extension_days : 14);
                                $active   = session()->hasOldInput() ? (bool) old("$key.is_active") : ($row ? (bool) $row->is_active : true);
                            @endphp
                            <tr class="hover:bg-cream/60">
                                <td class="px-5 py-3">
                                    <p class="font-semibold text-ink">{{ $stage->label() }}</p>
                                    <p class="text-xs text-muted">{{ $actors[$stage->value] ?? '' }}</p>
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <input type="number" min="1" max="365" name="{{ $name }}[duration_days]" value="{{ $duration }}"
                                           class="{{ $input }} {{ $errors->has("$key.duration_days") ? 'border-bad' : 'border-line' }}">
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <input type="number" min="0" max="60" name="{{ $name }}[reminder_days_before]" value="{{ $before }}"
                                           class="{{ $input }} {{ $errors->has("$key.reminder_days_before") ? 'border-bad' : 'border-line' }}">
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <input type="number" min="0" max="60" name="{{ $name }}[overdue_reminder_every_days]" value="{{ $overdue }}"
                                           class="{{ $input }} {{ $errors->has("$key.overdue_reminder_every_days") ? 'border-bad' : 'border-line' }}">
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <input type="number" min="0" max="365" name="{{ $name }}[max_extension_days]" value="{{ $extend }}"
                                           class="{{ $input }} {{ $errors->has("$key.max_extension_days") ? 'border-bad' : 'border-line' }}">
                                </td>
                                <td class="px-5 py-3 text-center">
                                    <input type="checkbox" name="{{ $name }}[is_active]" value="1" @checked($active)
                                           class="h-4 w-4 rounded border-line accent-gold" aria-label="Aktifkan tenggat {{ $stage->label() }}">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-4">
                <p class="text-xs text-muted">Tahap yang dinonaktifkan berjalan tanpa tenggat dan pengingat otomatis.</p>
                <x-button type="submit" variant="gold">Simpan tenggat</x-button>
            </div>
        </x-panel>
    </form>
</x-layouts.app>