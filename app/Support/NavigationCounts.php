<?php

namespace App\Support;

use App\Enums\RoleSlug;
use App\Models\User;
use App\Models\UserJournalRole;

/**
 * Angka antrean di menu sidebar, per kunci `count` item App\Support\Navigation. Dihitung hanya saat sidebar dirender,
 * memakai penghitung yang sama dengan tab halaman daftar.
 */
class NavigationCounts
{
    /**
     * @return array<string, int>
     */
    public static function for(User $user, ?UserJournalRole $assignment): array
    {
        $journal = $assignment?->journal;

        if ($journal === null) {
            return [];
        }

        return match ($assignment->role->slug) {
            RoleSlug::Eic->value => EicQueueCounts::for($journal, $user),
            // Section Editor yang juga EIC melihat copyediting seluruh jurnal, jadi angka miliknya sendiri tidak ditampilkan
            RoleSlug::SectionEditor->value => array_diff_key(
                SectionEditorQueueCounts::for($user, $journal),
                $user->hasRole(RoleSlug::Eic, $journal) ? ['copyediting' => true] : []
            ),
            RoleSlug::Reviewer->value   => ReviewerQueueCounts::for($user, $journal),
            RoleSlug::CopyEditor->value => CopyEditorQueueCounts::for($user, $journal),
            default                     => [],
        };
    }
}
