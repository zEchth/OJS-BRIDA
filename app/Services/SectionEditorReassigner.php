<?php

namespace App\Services;

use App\Models\Review;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mengganti Section Editor naskah yang sudah ditugaskan, oleh EIC atau Admin Jurnal. Satu transaksi dengan
 * baris naskah terkunci. Tahap naskah tidak berubah; review dan undangan yang berjalan tetap atas nama
 * pengundang semula (`invited_by`) tetapi sekarang ditangani Section Editor baru. Section Editor lama
 * kehilangan akses karena akses mengikuti `section_editor_id`.
 */
class SectionEditorReassigner
{
    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * Section Editor aktif di seksi naskah yang boleh menggantikan: bukan yang sekarang, bukan penulis
     * atau co-author naskah, dan bukan reviewer naskah ini (undangan yang tidak ditolak atau dibatalkan,
     * di ronde mana pun). Reviewer dan Section Editor satu naskah selalu orang berbeda, seperti aturan
     * undangan reviewer (temuan audit F03).
     *
     * @return Collection<int, User>
     */
    public function candidates(Submission $submission): Collection
    {
        $reviewerIds = $submission->reviews()
            ->whereNotIn('reviews.status', [Review::STATUS_CANCELLED, Review::STATUS_DECLINED])
            ->pluck('reviews.reviewer_id');

        return $submission->section->assignableEditors()->get()
            ->reject(fn (User $editor) => $editor->id === $submission->section_editor_id
                || $submission->isWrittenBy($editor)
                || $reviewerIds->contains($editor->id))
            ->values();
    }

    /**
     * @throws SectionEditorReassignmentBlockedException
     */
    public function reassign(Submission $submission, User $actor, int $newEditorId): void
    {
        DB::transaction(function () use ($submission, $actor, $newEditorId): void {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if (! $actor->fresh()?->can('reassignSectionEditor', $locked)) {
                throw new SectionEditorReassignmentBlockedException('Anda tidak berhak mengganti Section Editor naskah ini.');
            }

            $new = $this->candidates($locked)->firstWhere('id', $newEditorId);

            if ($new === null) {
                throw new SectionEditorReassignmentBlockedException(
                    'Section Editor yang dipilih tidak dapat menggantikan: harus aktif di seksi naskah ini, bukan editor saat ini, bukan penulis naskah, dan bukan reviewer naskah ini.',
                    'section_editor_id'
                );
            }

            $previous = $locked->sectionEditor;

            $locked->update([
                'section_editor_id'          => $new->id,
                'section_editor_assigned_at' => now(),
            ]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $actor->id,
                'action'        => 'editor_reassigned',
                'description'   => $new->name,
                'meta'          => ['from_editor_id' => $previous?->id, 'to_editor_id' => $new->id],
            ]);

            $this->notifier->sectionEditorReassigned($locked, $new, $previous);
        });
    }
}
