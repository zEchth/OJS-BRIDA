<?php

namespace App\Services;

use RuntimeException;

/** Keputusan screening tidak boleh dijalankan; pesannya aman ditampilkan ke EIC. */
class ScreeningBlockedException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }
}
