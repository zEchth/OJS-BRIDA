<?php

namespace App\Services;

use RuntimeException;

/** Pergantian Section Editor tidak boleh dijalankan; pesannya aman ditampilkan ke pengguna. */
class SectionEditorReassignmentBlockedException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }
}
