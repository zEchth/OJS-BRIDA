<?php

namespace App\Support;

use App\Models\Submission;

/**
 * Alamat halaman publik sebuah artikel: `/j/{slug}/artikel/{id}`. Dipakai sebagai resource pada deposit
 * Crossref; rute halaman artikelnya dibuat di tiket halaman artikel publik dan harus memakai pola yang sama.
 */
class ArticleUrl
{
    public static function for(Submission $submission): string
    {
        $submission->loadMissing('journal');

        return route('journal.home', $submission->journal).'/artikel/'.$submission->id;
    }
}
