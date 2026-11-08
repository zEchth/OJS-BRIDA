<?php

namespace App\Support;

use App\Enums\RoleSlug;
use App\Models\User;
use App\Models\UserNotification;

/**
 * Tautan tujuan sebuah notifikasi menurut jenis dan peran penerima. Tautan hanya diberikan bila penerima
 * masih berhak membuka halamannya (peran masih aktif, naskah masih ditugaskan); selain itu null dan
 * notifikasi tampil sebagai teks biasa.
 */
class NotificationLink
{
    public static function for(UserNotification $notification, User $user): ?string
    {
        $submission = $notification->submission;

        if ($submission === null || $submission->journal === null) {
            return null;
        }

        $journal = $submission->journal;

        return match ($notification->type) {
            'submission_received' => $user->can('viewAsEditor', $submission)
                ? route('journal.editorial.submissions.show', [$journal, $submission])
                : null,
            'recommendation_sent' => $user->can('viewAsEditor', $submission)
                ? route('journal.editorial.submissions.show', [$journal, $submission])
                : null,
            'editor_assigned', 'review_accepted', 'review_declined', 'review_submitted', 'review_updated', 'revision_submitted' => $user->can('viewAsSectionEditor', $submission)
                ? route('journal.editorial.assigned.show', [$journal, $submission])
                : null,
            'submission_in_review', 'desk_rejected', 'decision_made', 'revision_requested', 'copyedit_sent', 'article_scheduled', 'published' => $user->can('view', $submission)
                ? route('submissions.show', $submission)
                : null,
            'submission_terminated' => $user->can('view', $submission)
                ? route('submissions.show', $submission)
                : ($user->can('viewAsSectionEditor', $submission) ? route('journal.editorial.assigned.show', [$journal, $submission]) : null),
            'reviewer_invited' => $user->hasRole(RoleSlug::Reviewer, $journal)
                ? route('journal.review.invitations', $journal)
                : null,
            'copyedit_author_responded' => $user->can('viewAsCopyEditor', $submission)
                ? route('journal.copyediting.show', [$journal, $submission])
                : ($user->can('viewAsSectionEditor', $submission) ? route('journal.editorial.assigned.show', [$journal, $submission]) : null),
            'copyedit_revision_sent' => $user->can('view', $submission)
                ? route('submissions.show', $submission)
                : ($user->can('viewAsSectionEditor', $submission)
                    ? route('journal.editorial.assigned.show', [$journal, $submission])
                    : ($user->can('viewAsEditor', $submission) ? route('journal.editorial.submissions.show', [$journal, $submission]) : null)),
            'copyedit_completed' => $user->can('view', $submission)
                ? route('submissions.show', $submission)
                : ($user->can('viewAsCopyEditor', $submission) ? route('journal.copyediting.show', [$journal, $submission]) : null),
            'copyedit_assigned' => $user->can('viewAsCopyEditor', $submission)
                ? route('journal.copyediting.show', [$journal, $submission])
                : ($user->hasRole(RoleSlug::CopyEditor, $journal) ? route('journal.copyediting.index', $journal) : null),
            default => null,
        };
    }
}
