<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Membersihkan HTML dari editor teks kaya. Hanya tag dan atribut pada daftar putih yang lolos;
 * script, event handler, dan skema berbahaya (javascript:) dibuang.
 */
class RichText
{
    private static ?HtmlSanitizer $sanitizer = null;

    /** Membersihkan HTML; mengembalikan null bila hasilnya tidak berisi teks atau gambar. */
    public static function sanitize(?string $html): ?string
    {
        $clean = trim(self::sanitizer()->sanitize((string) $html));

        return self::isBlank($clean) ? null : $clean;
    }

    /** HTML sudah dibersihkan, aman untuk ditampilkan mentah. */
    public static function render(?string $html): string
    {
        return (string) self::sanitize($html);
    }

    public static function isBlank(?string $html): bool
    {
        if ($html === null) {
            return true;
        }

        return trim(strip_tags($html, '<img><hr><table>')) === '' && ! str_contains($html, '<img') && ! str_contains($html, '<hr');
    }

    private static function sanitizer(): HtmlSanitizer
    {
        if (self::$sanitizer) {
            return self::$sanitizer;
        }

        $aligned = ['class'];

        $config = (new HtmlSanitizerConfig)
            ->allowElement('p', $aligned)
            ->allowElement('h2', $aligned)
            ->allowElement('h3', $aligned)
            ->allowElement('h4', $aligned)
            ->allowElement('br')
            ->allowElement('hr')
            ->allowElement('strong')
            ->allowElement('b')
            ->allowElement('em')
            ->allowElement('i')
            ->allowElement('u')
            ->allowElement('s')
            ->allowElement('ul')
            ->allowElement('ol')
            ->allowElement('li')
            ->allowElement('blockquote')
            ->allowElement('a', ['href', 'title'])
            ->allowElement('img', ['src', 'alt', 'title'])
            ->allowElement('table')
            ->allowElement('thead')
            ->allowElement('tbody')
            ->allowElement('tr')
            ->allowElement('th', ['colspan', 'rowspan'])
            ->allowElement('td', ['colspan', 'rowspan'])
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->withMaxInputLength(500000);

        return self::$sanitizer = new HtmlSanitizer($config);
    }
}
