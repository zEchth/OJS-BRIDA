<?php

namespace App\Services;

use RuntimeException;

/** Unggah atau pengiriman revisi tidak boleh dijalankan; pesannya aman ditampilkan ke author. */
class RevisionBlockedException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }
}
