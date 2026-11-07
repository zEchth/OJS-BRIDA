<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Menghitung tenggat sebuah tahap dari pengaturan Tenggat Tahap jurnal. */
class StageDueDate
{
    /**
     * Baris tenggat tidak ada: durasi bawaan. Ada tetapi nonaktif: jurnal sengaja tidak memantau tahap
     * ini, jadi tidak ada tenggat (NULL, tidak pernah terlambat). Konfigurasi tenggat tidak pernah
     * memblokir transisi naskah.
     */
    public static function for(int $journalId, DeadlineStage $stage, Carbon $from): ?Carbon
    {
        $deadline = DB::table('journal_stage_deadlines')
            ->where('journal_id', $journalId)
            ->where('stage', $stage->value)
            ->first();

        if ($deadline === null) {
            return $from->copy()->addDays($stage->defaultDays());
        }

        return $deadline->is_active ? $from->copy()->addDays((int) $deadline->duration_days) : null;
    }
}
