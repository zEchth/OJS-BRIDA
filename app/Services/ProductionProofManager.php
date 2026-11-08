<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Models\ProductionProof;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Pemeriksaan galley final oleh author: editor mengirim sekali, author menjawab sekali (setuju atau minta
 * perbaikan) dan jawabannya final. Setiap aksi satu transaksi dengan baris naskah terkunci.
 */
class ProductionProofManager
{
    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * Mengirim galley ke author. Otorisasi editor sudah diperiksa Policy; di sini hanya keadaan data.
     *
     * @throws ProductionBlockedException
     */
    public function send(Submission $submission, User $sender, ?string $notes): ProductionProof
    {
        return DB::transaction(function () use ($submission, $sender, $notes): ProductionProof {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== SubmissionStatus::InProduction) {
                throw new ProductionBlockedException('Galley hanya dapat dikirim ke author saat naskah di tahap produksi.');
            }

            if (ProductionProof::where('submission_id', $locked->id)->exists()) {
                throw new ProductionBlockedException('Galley sudah pernah dikirim ke author untuk diperiksa.');
            }

            if (! $locked->productionFiles()->where('file_type', 'pdf')->exists()) {
                throw new ProductionBlockedException('Unggah minimal satu galley PDF sebelum mengirimnya ke author.');
            }

            $proof = ProductionProof::create([
                'submission_id' => $locked->id,
                'sent_by'       => $sender->id,
                'sent_notes'    => filled($notes) ? trim($notes) : null,
                'sent_at'       => now(),
            ]);

            $this->log($locked, $sender, 'production_proof_sent', null, ['production_proof_id' => $proof->id]);
            $this->notifier->proofSent($locked);

            return $proof;
        });
    }

    /**
     * @param  'approved'|'changes_requested'  $response
     *
     * @throws ProductionBlockedException
     */
    public function respond(Submission $submission, User $author, string $response, ?string $notes): ProductionProof
    {
        return DB::transaction(function () use ($submission, $author, $response, $notes): ProductionProof {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->author_id !== $author->id) {
                throw new ProductionBlockedException('Anda bukan pemilik naskah ini.');
            }

            $proof = ProductionProof::where('submission_id', $locked->id)->lockForUpdate()->first();

            if ($locked->status !== SubmissionStatus::InProduction || $proof === null) {
                throw new ProductionBlockedException('Tidak ada galley yang menunggu jawaban Anda.');
            }

            if ($proof->response !== null) {
                throw new ProductionBlockedException('Anda sudah menjawab pemeriksaan galley ini. Jawaban tidak dapat diubah.');
            }

            if (! in_array($response, ProductionProof::RESPONSES, true)) {
                throw new ProductionBlockedException('Pilih setuju atau minta perbaikan.', 'proof_response');
            }

            if ($response === ProductionProof::RESPONSE_CHANGES_REQUESTED && blank($notes)) {
                throw new ProductionBlockedException('Jelaskan perbaikan yang Anda minta.', 'proof_response_notes');
            }

            $proof->update([
                'response'       => $response,
                'response_notes' => filled($notes) ? trim($notes) : null,
                'responded_at'   => now(),
            ]);

            $this->log($locked, $author, 'production_proof_responded', $response === ProductionProof::RESPONSE_APPROVED ? 'Disetujui' : 'Perbaikan diminta', [
                'production_proof_id' => $proof->id,
                'response'            => $response,
            ]);
            $this->notifier->proofResponded($locked, $response);

            return $proof;
        });
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function log(Submission $submission, User $actor, string $action, ?string $description, array $meta): void
    {
        SubmissionLog::create([
            'submission_id' => $submission->id,
            'user_id'       => $actor->id,
            'action'        => $action,
            'description'   => $description,
            'meta'          => $meta,
        ]);
    }
}
