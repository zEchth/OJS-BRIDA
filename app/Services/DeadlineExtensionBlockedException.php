<?php

namespace App\Services;

use RuntimeException;

/** Perpanjangan tenggat tidak boleh dijalankan; pesannya aman ditampilkan ke editor. */
class DeadlineExtensionBlockedException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }
}
