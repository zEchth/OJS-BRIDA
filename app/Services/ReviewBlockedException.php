<?php

namespace App\Services;

use RuntimeException;

/** Undangan reviewer tidak boleh dijalankan; pesannya aman ditampilkan ke Section Editor. */
class ReviewBlockedException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }
}
