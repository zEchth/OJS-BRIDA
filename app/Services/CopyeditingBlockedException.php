<?php

namespace App\Services;

use RuntimeException;

/** Penugasan atau langkah copyediting tidak boleh dijalankan; pesannya aman ditampilkan ke editor. */
class CopyeditingBlockedException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }
}
