<?php

namespace App\Services;

use RuntimeException;

/** Langkah production tidak boleh dijalankan; pesannya aman ditampilkan ke editor. */
class ProductionBlockedException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }
}
