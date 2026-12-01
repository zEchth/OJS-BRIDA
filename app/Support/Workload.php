<?php

namespace App\Support;

use App\Models\Copyediting;
use App\Models\Journal;
use App\Models\Review;
use App\Models\Submission;
use Illuminate\Support\Collection;

/**
 * Keterangan beban kerja calon Section Editor, reviewer, dan Copy Editor di satu jurnal, untuk ditampilkan saat memilih.
 * Hitungannya sama dengan angka yang dilihat orang itu sendiri (kartu Naskah Aktif, menu Undangan dan Berjalan, menu
 * Penugasan). Setiap method memakai satu query dan mengembalikan keterangan untuk semua id yang diminta, termasuk yang
 * tidak punya beban. Hanya jumlah: judul naskah lain tidak diperlihatkan.
 */
class Workload
{
    /**
     * @param  iterable<int>  $editorIds
     * @return array<int, string>
     */
    public static function sectionEditors(Journal $journal, iterable $editorIds): array
    {
        $ids = collect($editorIds)->unique()->values();

        // Sama dengan Submission::scopeAssignedToEditor, untuk banyak editor sekaligus: naskah tulisan sendiri tidak dihitung
        $totals = Submission::query()
            ->where('journal_id', $journal->id)
            ->whereIn('section_editor_id', $ids)
            ->active()
            ->whereColumn('author_id', '!=', 'section_editor_id')
            ->whereDoesntHave('contributors', fn ($query) => $query->whereColumn('submission_authors.user_id', 'submissions.section_editor_id'))
            ->groupBy('section_editor_id')
            ->selectRaw('section_editor_id, count(*) as total')
            ->pluck('total', 'section_editor_id');

        return self::notes($ids, fn (int $id) => $totals->get($id) ? $totals->get($id).' naskah aktif' : 'tidak ada naskah aktif');
    }

    /**
     * @param  iterable<int>  $reviewerIds
     * @return array<int, string>
     */
    public static function reviewers(Journal $journal, iterable $reviewerIds): array
    {
        $ids = collect($reviewerIds)->unique()->values();

        $totals = Review::query()
            ->liveIn($journal)
            ->whereIn('reviews.reviewer_id', $ids)
            ->whereIn('reviews.status', [Review::STATUS_ACCEPTED, Review::STATUS_INVITED])
            ->groupBy('reviews.reviewer_id', 'reviews.status')
            ->selectRaw('reviews.reviewer_id, reviews.status, count(*) as total')
            ->get()
            ->groupBy('reviewer_id');

        return self::notes($ids, function (int $id) use ($totals): string {
            $byStatus = $totals->get($id, collect())->pluck('total', 'status');

            $parts = array_filter([
                $byStatus->get(Review::STATUS_ACCEPTED) ? $byStatus->get(Review::STATUS_ACCEPTED).' review berjalan' : null,
                $byStatus->get(Review::STATUS_INVITED) ? $byStatus->get(Review::STATUS_INVITED).' undangan menunggu' : null,
            ]);

            return $parts === [] ? 'tidak ada review berjalan' : implode(' · ', $parts);
        });
    }

    /**
     * @param  iterable<int>  $copyEditorIds
     * @return array<int, string>
     */
    public static function copyEditors(Journal $journal, iterable $copyEditorIds): array
    {
        $ids = collect($copyEditorIds)->unique()->values();

        $totals = Copyediting::query()
            ->openIn($journal)
            ->whereIn('copyeditor_id', $ids)
            ->groupBy('copyeditor_id')
            ->selectRaw('copyeditor_id, count(*) as total')
            ->pluck('total', 'copyeditor_id');

        return self::notes($ids, fn (int $id) => $totals->get($id) ? $totals->get($id).' tugas berjalan' : 'tidak ada tugas berjalan');
    }

    /**
     * @param  Collection<int, int>  $ids
     * @param  callable(int): string  $note
     * @return array<int, string>
     */
    private static function notes(Collection $ids, callable $note): array
    {
        return $ids->mapWithKeys(fn (int $id) => [$id => $note($id)])->all();
    }
}
