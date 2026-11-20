<?php

namespace App\Enums;

enum RoleSlug: string
{
    case SystemAdmin   = 'system_admin';
    case JournalAdmin  = 'journal_admin';
    case Eic           = 'eic';
    case SectionEditor = 'section_editor';
    case CopyEditor    = 'copy_editor';
    case Reviewer      = 'reviewer';
    case Author        = 'author';

    public function label(): string
    {
        return match ($this) {
            self::SystemAdmin   => 'Admin Sistem',
            self::JournalAdmin  => 'Admin Jurnal',
            self::Eic           => 'Editor in Chief (EIC)',
            self::SectionEditor => 'Section Editor',
            self::CopyEditor    => 'Copy Editor',
            self::Reviewer      => 'Reviewer',
            self::Author        => 'Author',
        };
    }

    public function isSystem(): bool
    {
        return $this === self::SystemAdmin;
    }
}
