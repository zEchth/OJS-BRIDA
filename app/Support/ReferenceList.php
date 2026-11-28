<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Daftar pustaka artikel (teks bebas, satu rujukan per baris): pemecahan per rujukan dan pengenalan DOI yang
 * tertulis di dalamnya, untuk halaman artikel dan deposit Crossref.
 */
class ReferenceList
{
    /**
     * DOI polos, berawalan `doi:`, atau alamat doi.org. DOI yang menjadi bagian alamat situs lain tidak dikenali
     * supaya alamat itu tidak terpotong.
     */
    private const DOI_PATTERN = '~(?<![\w/.=\-])(?:(?<resolver>(?:https?://)?(?:dx\.|www\.)?doi\.org/)|doi:\s*)?(?<doi>10\.\d{4,9}/[^\s<>"“”]+)~iu';

    /**
     * Baris kosong dilewati.
     *
     * @return list<string>
     */
    public static function entries(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text) ?: []), fn (string $line): bool => $line !== ''));
    }

    /** DOI pertama yang tertulis pada satu rujukan. */
    public static function doi(string $entry): ?string
    {
        return self::matches($entry)[0]['doi'] ?? null;
    }

    /** Teks asli dengan setiap DOI ditampilkan sebagai tautan `https://doi.org/...` (pedoman tampilan Crossref). */
    public static function linked(string $text): HtmlString
    {
        $html   = '';
        $cursor = 0;

        foreach (self::matches($text) as ['offset' => $offset, 'length' => $length, 'doi' => $doi]) {
            $url = 'https://doi.org/'.strtr(rawurlencode($doi), ['%2F' => '/', '%28' => '(', '%29' => ')', '%3A' => ':', '%3B' => ';']);

            $html .= e(substr($text, $cursor, $offset - $cursor))
                .'<a href="'.e($url).'" rel="noopener" class="break-all text-info hover:underline">'.e('https://doi.org/'.$doi).'</a>';
            $cursor = $offset + $length;
        }

        return new HtmlString($html.e(substr($text, $cursor)));
    }

    /**
     * Posisi (dalam byte) tiap DOI beserta awalannya.
     *
     * @return list<array{offset: int, length: int, doi: string}>
     */
    private static function matches(string $text): array
    {
        preg_match_all(self::DOI_PATTERN, $text, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        return array_map(function (array $match): array {
            [$written, $position] = $match['doi'];
            $written              = self::withoutTrailingPunctuation($written);
            // Alamat doi.org boleh ditulis ter-encode, mis. %28 untuk kurung buka
            $decoded = ($match['resolver'][0] ?? '') !== '' ? rawurldecode($written) : $written;

            return [
                'offset' => $match[0][1],
                'length' => $position - $match[0][1] + strlen($written),
                'doi'    => mb_check_encoding($decoded, 'UTF-8') ? $decoded : $written,
            ];
        }, $found);
    }

    /** Tanda baca penutup kalimat bukan bagian DOI; kurung tutup dipertahankan bila berpasangan di dalam DOI. */
    private static function withoutTrailingPunctuation(string $doi): string
    {
        $pairs = [')' => '(', ']' => '[', '}' => '{'];

        while ($doi !== '') {
            $last     = substr($doi, -1);
            $unpaired = isset($pairs[$last]) && substr_count($doi, $last) > substr_count($doi, $pairs[$last]);

            if (! $unpaired && ! str_contains('.,;:\'', $last)) {
                break;
            }

            $doi = substr($doi, 0, -1);
        }

        return $doi;
    }
}
