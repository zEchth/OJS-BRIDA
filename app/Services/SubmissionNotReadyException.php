<?php

namespace App\Services;

use RuntimeException;

/** Naskah belum memenuhi syarat kirim; membawa daftar hal yang masih kurang. */
class SubmissionNotReadyException extends RuntimeException
{
    /**
     * @param  list<array{message: string, step: string}>  $blockers
     */
    public function __construct(public readonly array $blockers)
    {
        parent::__construct('Naskah belum siap dikirim.');
    }
}
