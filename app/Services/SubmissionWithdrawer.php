<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Penarikan naskah oleh author. Satu transaksi dengan baris naskah terkunci, sehingga dua permintaan
 * serentak tidak bisa membuat transisi atau log ganda.
 */
class SubmissionWithdrawer
{
    /**
     * @return bool false bila naskah sudah tidak bisa ditarik (mis. sudah ditarik oleh permintaan lain)
     */
    public function withdraw(Submission $submission, User $actor, ?string $reason): bool
    {
        return DB::transaction(function () use ($submission, $actor, $reason): bool {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            // Draft tidak ditarik tetapi dihapus; status lain mengikuti aturan transisi enum
            if ($locked->isDraft() || ! $locked->status->canTransitionTo(SubmissionStatus::Withdrawn)) {
                return false;
            }

            $from = $locked->status;

            $locked->update([
                'status'        => SubmissionStatus::Withdrawn,
                'current_stage' => null,
                'due_at'        => null,
            ]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $actor->id,
                'action'        => 'withdrawn',
                'from_status'   => $from->value,
                'to_status'     => SubmissionStatus::Withdrawn->value,
                'description'   => filled($reason) ? trim($reason) : null,
            ]);

            return true;
        });
    }
}
