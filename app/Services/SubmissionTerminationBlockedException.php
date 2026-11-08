<?php

namespace App\Services;

use RuntimeException;

/** Penghentian naskah tidak boleh dijalankan; pesannya aman ditampilkan ke EIC atau Admin Jurnal. */
class SubmissionTerminationBlockedException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }
}
