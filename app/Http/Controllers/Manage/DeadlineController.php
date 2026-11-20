<?php

namespace App\Http\Controllers\Manage;

use App\Enums\DeadlineStage;
use App\Http\Controllers\Controller;
use App\Models\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DeadlineController extends Controller
{
    public function edit(Journal $journal): View
    {
        $rows = DB::table('journal_stage_deadlines')
            ->where('journal_id', $journal->id)
            ->get()
            ->keyBy('stage');

        return view('manage.deadlines', [
            'journal' => $journal,
            'stages'  => DeadlineStage::cases(),
            'rows'    => $rows,
        ]);
    }

    public function update(Request $request, Journal $journal): RedirectResponse
    {
        $rules      = [];
        $attributes = [];

        foreach (DeadlineStage::cases() as $stage) {
            $key   = "deadlines.{$stage->value}";
            $label = $stage->label();

            $rules["{$key}.duration_days"]               = ['required', 'integer', 'min:1', 'max:365'];
            $rules["{$key}.reminder_days_before"]        = ['required', 'integer', 'min:0', 'max:60', "lte:{$key}.duration_days"];
            $rules["{$key}.overdue_reminder_every_days"] = ['required', 'integer', 'min:0', 'max:60'];
            $rules["{$key}.max_extension_days"]          = ['nullable', 'integer', 'min:0', 'max:365'];

            $attributes["{$key}.duration_days"]               = "durasi {$label}";
            $attributes["{$key}.reminder_days_before"]        = "pengingat {$label}";
            $attributes["{$key}.overdue_reminder_every_days"] = "ulang pengingat terlambat {$label}";
            $attributes["{$key}.max_extension_days"]          = "batas perpanjangan {$label}";
        }

        $data = $request->validate(
            $rules,
            ['deadlines.*.reminder_days_before.lte' => 'Pengingat sebelum tenggat tidak boleh lebih lama dari durasi tahap.'],
            $attributes
        );

        foreach (DeadlineStage::cases() as $stage) {
            $input     = $data['deadlines'][$stage->value];
            $extension = $input['max_extension_days'] ?? null;

            $values = [
                'duration_days'               => (int) $input['duration_days'],
                'reminder_days_before'        => (int) $input['reminder_days_before'],
                'overdue_reminder_every_days' => (int) $input['overdue_reminder_every_days'],
                'max_extension_days'          => $extension === null ? null : (int) $extension,
                'is_active'                   => (bool) $request->input("deadlines.{$stage->value}.is_active"),
                'updated_at'                  => now(),
            ];

            $query = DB::table('journal_stage_deadlines')
                ->where(['journal_id' => $journal->id, 'stage' => $stage->value]);

            if ($query->exists()) {
                $query->update($values);
            } else {
                DB::table('journal_stage_deadlines')->insert($values + [
                    'journal_id' => $journal->id,
                    'stage'      => $stage->value,
                    'created_at' => now(),
                ]);
            }
        }

        return redirect()
            ->route('journal.manage.deadlines.edit', $journal)
            ->with('status', 'Tenggat tahap disimpan. Berlaku untuk tahap yang dimulai setelah ini.');
    }
}
