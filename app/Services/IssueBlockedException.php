<?php

namespace App\Services;

use RuntimeException;

/** Penyusunan edisi tidak boleh dijalankan; pesannya aman ditampilkan ke EIC. */
class IssueBlockedException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }
}
