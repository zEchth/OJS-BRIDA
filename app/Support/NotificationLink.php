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
        if ($notification->type === 'role_requested') {
            $journal = $notification->journal;

            return $journal !== null && $user->hasRole(RoleSlug::JournalAdmin, $journal)
                ? route('journal.manage.members.index', [$journal, 'status' => 'pending'])
                : null;
        }

        if (in_array($notification->type, ['accreditation_expiring', 'accreditation_expired'], true)) {
            $journal = $notification->journal;

            return $journal !== null && $user->hasRole(RoleSlug::JournalAdmin, $journal)
                ? route('journal.manage.settings.edit', $journal).'#akreditasi'
                : null;
        }

        if ($notification->type === 'issue_publish_failed') {
            $journal = $notification->journal;

            return $journal !== null && $user->hasRole(RoleSlug::Eic, $journal)
                ? route('journal.editorial.issues.index', $journal)
                : null;
        }

        $submission = $notification->submission;

        if ($submission === null || $submission->journal === null) {
            return null;
        }

        $journal = $submission->journal;

        return match ($notification->type) {
            'submission_received', 'submission_resubmitted' => $user->can('viewAsEditor', $submission)
                ? route('journal.editorial.submissions.show', [$journal, $submission])
                : null,
            'recommendation_sent' => $user->can('viewAsEditor', $submission)
                ? route('journal.editorial.submissions.show', [$journal, $submission])
                : null,
            'editor_assigned', 'review_accepted', 'review_declined', 'review_submitted', 'review_updated', 'revision_submitted' => $user->can('viewAsSectionEditor', $submission)
                ? route('journal.editorial.assigned.show', [$journal, $submission])
                : null,
            'draft_expiring', 'submission_in_review', 'submission_returned', 'desk_rejected', 'decision_made', 'revision_requested', 'copyedit_sent', 'proof_sent', 'article_scheduled', 'published' => $user->can('view', $submission)
                ? route('submissions.show', $submission)
                : null,
            'submission_terminated' => $user->can('view', $submission)
                ? route('submissions.show', $submission)
                : ($user->can('viewAsSectionEditor', $submission) ? route('journal.editorial.assigned.show', [$journal, $submission]) : null),
            'invitation_expired' => $user->can('viewAsSectionEditor', $submission)
                ? route('journal.editorial.assigned.show', [$journal, $submission])
                : ($user->hasRole(RoleSlug::Reviewer, $journal) ? route('journal.review.invitations', $journal) : null),
            'reviewer_invited' => $user->hasRole(RoleSlug::Reviewer, $journal)
                ? route('journal.review.invitations', $journal)
                : null,
            'proof_responded' => $user->can('viewAsSectionEditor', $submission)
                ? route('journal.editorial.assigned.show', [$journal, $submission])
                : ($user->can('viewAsEditor', $submission) ? route('journal.editorial.submissions.show', [$journal, $submission]) : null),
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
            'deadline_reminder', 'deadline_extended' => match (true) {
                $user->can('viewAsSectionEditor', $submission) => route('journal.editorial.assigned.show', [$journal, $submission]),
                $user->can('viewAsEditor', $submission)        => route('journal.editorial.submissions.show', [$journal, $submission]),
                $user->can('viewAsCopyEditor', $submission)    => route('journal.copyediting.show', [$journal, $submission]),
                $user->can('view', $submission)                => route('submissions.show', $submission),
                $user->hasRole(RoleSlug::Reviewer, $journal)   => route('journal.review.active', $journal),
                default                                        => null,
            },
            default => null,
        };
    }
}
