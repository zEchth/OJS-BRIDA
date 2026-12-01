<?php

namespace App\Services;

use RuntimeException;

/** Perbaikan berkas atau pengiriman ulang tidak boleh dijalankan; pesannya aman ditampilkan ke author. */
class SubmissionFixBlockedException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }
}
