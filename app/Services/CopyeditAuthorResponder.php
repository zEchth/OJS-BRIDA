<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Jawaban author atas hasil sunting: setuju atau minta perbaikan, satu kali dan final. Satu transaksi
 * dengan baris naskah terkunci, sehingga dua tab tidak membuat jawaban ganda.
 */
class CopyeditAuthorResponder
{
    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * @param  'approved'|'changes_requested'  $response
     *
     * @throws CopyeditingBlockedException
     */
    public function respond(Submission $submission, User $author, string $response, ?string $notes): Copyediting
    {
        return DB::transaction(function () use ($submission, $author, $response, $notes): Copyediting {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->author_id !== $author->id) {
                throw new CopyeditingBlockedException('Anda bukan pemilik naskah ini.');
            }

            $copyediting = Copyediting::where('submission_id', $locked->id)->lockForUpdate()->first();

            if ($locked->status !== SubmissionStatus::InCopyediting || $copyediting === null || $copyediting->sent_to_author_at === null) {
                throw new CopyeditingBlockedException('Tidak ada hasil sunting yang menunggu jawaban Anda.');
            }

            if ($copyediting->author_response !== null) {
                throw new CopyeditingBlockedException('Anda sudah menjawab hasil sunting ini. Jawaban tidak dapat diubah.');
            }

            if (! in_array($response, Copyediting::RESPONSES, true)) {
                throw new CopyeditingBlockedException('Pilih setuju atau minta perbaikan.', 'author_response');
            }

            if ($response === Copyediting::RESPONSE_CHANGES_REQUESTED && blank($notes)) {
                throw new CopyeditingBlockedException('Jelaskan perbaikan yang Anda minta.', 'author_response_notes');
            }

            $copyediting->update([
                'author_response'       => $response,
                'author_response_notes' => filled($notes) ? trim($notes) : null,
                'author_responded_at'   => now(),
            ]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $author->id,
                'action'        => 'copyedit_author_responded',
                'description'   => $response === Copyediting::RESPONSE_APPROVED ? 'Disetujui' : 'Perbaikan diminta',
                'meta'          => ['copyediting_id' => $copyediting->id, 'response' => $response],
            ]);

            $this->notifier->copyeditAuthorResponded($locked, $copyediting->copyeditor, $response);

            return $copyediting;
        });
    }
}
