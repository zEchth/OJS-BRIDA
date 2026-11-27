<?php

namespace App\Policies;

use App\Enums\RoleSlug;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\User;

/** Edisi dikelola EIC aktif di jurnal edisi itu. Edisi terbit dan diarsipkan terkunci, kecuali sampul edisi terbit. */
class IssuePolicy
{
    public function viewAny(User $user, Journal $journal): bool
    {
        return $user->hasRole(RoleSlug::Eic, $journal);
    }

    public function create(User $user, Journal $journal): bool
    {
        return $user->hasRole(RoleSlug::Eic, $journal);
    }

    /** Mengubah volume, nomor, tahun, judul, dan deskripsi: hanya sebelum terbit. */
    public function update(User $user, Issue $issue): bool
    {
        return $user->hasRole(RoleSlug::Eic, $issue->journal) && $issue->isEditable();
    }

    /** Mengunggah dan menghapus sampul: juga setelah terbit, karena sampul tidak mengubah identitas atau isi edisi. */
    public function manageCover(User $user, Issue $issue): bool
    {
        return $user->hasRole(RoleSlug::Eic, $issue->journal) && $issue->status !== Issue::STATUS_ARCHIVED;
    }

    /** Mengarsipkan: hanya edisi draf yang belum berisi artikel, agar tidak ada artikel tertinggal. */
    public function archive(User $user, Issue $issue): bool
    {
        return $user->hasRole(RoleSlug::Eic, $issue->journal)
            && $issue->status === Issue::STATUS_DRAFT
            && ($issue->articles_count ?? $issue->articles()->count()) === 0;
    }

    /** Memulihkan edisi dari arsip. Edisi hanya bisa diarsipkan dari draf, jadi pulih sebagai draf. */
    public function restore(User $user, Issue $issue): bool
    {
        return $user->hasRole(RoleSlug::Eic, $issue->journal) && $issue->status === Issue::STATUS_ARCHIVED;
    }

    /** Melihat susunan edisi (termasuk edisi terbit dan arsip). */
    public function view(User $user, Issue $issue): bool
    {
        return $user->hasRole(RoleSlug::Eic, $issue->journal);
    }

    /** Menyusun isi edisi (masuk, keluar, urutan, halaman): hanya sebelum terbit. */
    public function compose(User $user, Issue $issue): bool
    {
        return $user->hasRole(RoleSlug::Eic, $issue->journal) && $issue->isEditable();
    }

    /** Menjadwalkan terbit: edisi draf. */
    public function schedule(User $user, Issue $issue): bool
    {
        return $user->hasRole(RoleSlug::Eic, $issue->journal) && $issue->status === Issue::STATUS_DRAFT;
    }

    /** Menerbitkan sekarang: edisi draf atau terjadwal (penerbitan otomatis menunggu scheduler Fase 9). */
    public function publish(User $user, Issue $issue): bool
    {
        return $user->hasRole(RoleSlug::Eic, $issue->journal) && in_array($issue->status, [Issue::STATUS_DRAFT, Issue::STATUS_SCHEDULED], true);
    }

    /** Membatalkan jadwal: edisi terjadwal kembali ke draf. */
    public function unschedule(User $user, Issue $issue): bool
    {
        return $user->hasRole(RoleSlug::Eic, $issue->journal) && $issue->status === Issue::STATUS_SCHEDULED;
    }
}
