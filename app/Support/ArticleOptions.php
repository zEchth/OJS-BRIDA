<?php

namespace App\Support;

/** Pilihan bahasa, lisensi, dan pemegang hak cipta untuk metadata artikel. */
class ArticleOptions
{
    /**
     * @return array<string, string> kode bahasa => nama
     */
    public static function languages(): array
    {
        return ['id' => 'Indonesia', 'en' => 'Inggris', 'ms' => 'Melayu', 'ar' => 'Arab'];
    }

    /**
     * @return array<string, string> URL lisensi => nama
     */
    public static function licenses(): array
    {
        return [
            'https://creativecommons.org/licenses/by/4.0/'       => 'CC BY 4.0',
            'https://creativecommons.org/licenses/by-sa/4.0/'    => 'CC BY-SA 4.0',
            'https://creativecommons.org/licenses/by-nc/4.0/'    => 'CC BY-NC 4.0',
            'https://creativecommons.org/licenses/by-nc-sa/4.0/' => 'CC BY-NC-SA 4.0',
            'https://creativecommons.org/licenses/by-nd/4.0/'    => 'CC BY-ND 4.0',
            'https://creativecommons.org/publicdomain/zero/1.0/' => 'CC0 1.0 (domain publik)',
        ];
    }

    /**
     * @return array<string, string> nilai journals/submissions.copyright_holder => label
     */
    public static function copyrightHolders(): array
    {
        return ['author' => 'Penulis', 'journal' => 'Jurnal'];
    }
}
