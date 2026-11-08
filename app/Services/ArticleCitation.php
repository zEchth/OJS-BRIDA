<?php

namespace App\Services;

use App\Models\Submission;
use App\Support\ArticleUrl;
use Illuminate\Support\Str;

/**
 * Pembentuk sitasi satu artikel terbit: APA 7 (teks), BibTeX, dan RIS. Semua format memakai metadata yang sama,
 * sehingga kutipan di layar dan berkas unduhan tidak saling berbeda. Nama penulis dipecah dengan kata terakhir
 * sebagai nama keluarga, aturan yang sama dengan deposit Crossref.
 */
class ArticleCitation
{
    public const FORMAT_BIBTEX = 'bibtex';

    public const FORMAT_RIS = 'ris';

    /** @var list<string> */
    public const DOWNLOAD_FORMATS = [self::FORMAT_BIBTEX, self::FORMAT_RIS];

    /** Sitasi APA 7 sebagai teks biasa, siap disalin. */
    public function apa(Submission $submission): string
    {
        $data    = $this->data($submission);
        $authors = $this->apaAuthors($data['authors']);

        // Tanpa penulis, APA memindahkan judul ke posisi penulis: "Judul. (Tahun). Jurnal, ..."
        $text = $authors !== ''
            ? $authors.' ('.$data['year'].'). '.$this->endWithPeriod($data['title']).' '.$data['journal']
            : $this->endWithPeriod($data['title']).' ('.$data['year'].'). '.$data['journal'];

        if ($data['volume'] !== null) {
            $text .= ', '.$data['volume'].($data['number'] !== null ? '('.$data['number'].')' : '');
        }
        if ($data['pages'] !== null) {
            $text .= ', '.$data['pages'];
        }

        $text .= '.';

        return $text.' '.($data['doiUrl'] ?? $data['url']);
    }

    public function bibtex(Submission $submission): string
    {
        $data = $this->data($submission);
        $key  = Str::of($data['authors'][0]['family'] ?? 'artikel')->ascii()->lower()->replaceMatches('/[^a-z0-9]/', '')->toString().$data['year'].'_'.$submission->id;

        $fields = [
            'author'    => implode(' and ', array_map(fn (array $a) => $this->bibEscape($a['family'].($a['given'] !== '' ? ', '.$a['given'] : '')), $data['authors'])),
            'title'     => '{'.$this->bibEscape($data['title']).'}',
            'journal'   => $this->bibEscape($data['journal']),
            'year'      => $data['year'],
            'volume'    => $data['volume'],
            'number'    => $data['number'],
            'pages'     => $data['pages'] !== null ? str_replace('–', '--', $data['pages']) : null,
            'doi'       => $data['doi'],
            'url'       => $data['url'],
            'issn'      => $data['issn'],
            'publisher' => $data['publisher'] !== null ? $this->bibEscape($data['publisher']) : null,
            'keywords'  => $data['keywords'] !== [] ? $this->bibEscape(implode(', ', $data['keywords'])) : null,
        ];

        $lines = [];
        foreach ($fields as $name => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $lines[] = "  {$name} = {{$value}}";
        }

        return "@article{{$key},\n".implode(",\n", $lines)."\n}\n";
    }

    public function ris(Submission $submission): string
    {
        $data = $this->data($submission);

        $lines = ['TY  - JOUR'];
        foreach ($data['authors'] as $author) {
            $lines[] = 'AU  - '.$author['family'].($author['given'] !== '' ? ', '.$author['given'] : '');
        }
        $lines[] = 'TI  - '.$data['title'];
        $lines[] = 'T2  - '.$data['journal'];
        $lines[] = 'PY  - '.$data['year'];

        $optional = [
            'VL' => $data['volume'],
            'IS' => $data['number'],
            'SP' => $data['pageStart'],
            'EP' => $data['pageEnd'],
            'DO' => $data['doi'],
            'UR' => $data['url'],
            'SN' => $data['issn'],
            'PB' => $data['publisher'],
            'LA' => $data['language'],
            'AB' => $data['abstract'] !== null ? preg_replace('/\s+/', ' ', $data['abstract']) : null,
        ];
        foreach ($optional as $tag => $value) {
            if ($value !== null && $value !== '') {
                $lines[] = "{$tag}  - {$value}";
            }
        }
        foreach ($data['keywords'] as $keyword) {
            $lines[] = 'KW  - '.$keyword;
        }
        $lines[] = 'ER  - ';

        return implode("\r\n", $lines)."\r\n";
    }

    /** Isi, nama berkas, dan tipe media untuk format unduhan. */
    public function download(Submission $submission, string $format): array
    {
        $base = 'artikel-'.$submission->id;

        return match ($format) {
            self::FORMAT_BIBTEX => [$this->bibtex($submission), $base.'.bib', 'application/x-bibtex'],
            self::FORMAT_RIS    => [$this->ris($submission), $base.'.ris', 'application/x-research-info-systems'],
        };
    }

    /**
     * @return array{authors: list<array{family: string, given: string}>, title: string, journal: string, year: string, volume: ?string, number: ?string, pages: ?string, pageStart: ?string, pageEnd: ?string, doi: ?string, doiUrl: ?string, url: string, issn: ?string, publisher: ?string, keywords: list<string>, language: ?string, abstract: ?string}
     */
    private function data(Submission $submission): array
    {
        $submission->loadMissing(['journal', 'metadata', 'contributors', 'issueArticle.issue']);

        $journal = $submission->journal;
        $issue   = $submission->issueArticle?->issue;
        $item    = $submission->issueArticle;
        $meta    = $submission->metadata;
        $doi     = filled($meta?->doi) ? $meta->doi : null;

        $start = filled($item?->page_start) ? $item->page_start : null;
        $end   = filled($item?->page_end) ? $item->page_end : null;

        return [
            'authors'   => $submission->contributors->map(fn ($author) => $this->splitName($author->author_name))->filter(fn ($a) => $a['family'] !== '')->values()->all(),
            'title'     => trim($submission->title),
            'journal'   => $journal->name,
            'year'      => (string) ($submission->published_at?->year ?? $issue?->year),
            'volume'    => $issue?->volume,
            'number'    => $issue?->number,
            'pages'     => $start !== null ? $start.($end !== null ? '–'.$end : '') : null,
            'pageStart' => $start,
            'pageEnd'   => $end,
            'doi'       => $doi,
            'doiUrl'    => $doi !== null ? 'https://doi.org/'.$doi : null,
            'url'       => ArticleUrl::for($submission),
            'issn'      => $journal->eissn ?: $journal->issn,
            'publisher' => $journal->publisher ?: null,
            'keywords'  => collect(explode(',', (string) $meta?->keywords))->map(fn ($k) => trim($k))->filter()->values()->all(),
            'language'  => $meta?->language,
            'abstract'  => filled($submission->abstract) ? $submission->abstract : null,
        ];
    }

    /**
     * @return array{family: string, given: string}
     */
    private function splitName(string $fullName): array
    {
        $name = trim(preg_replace('/\s+/', ' ', $fullName));
        $pos  = strrpos($name, ' ');

        return $pos === false
            ? ['family' => $name, 'given' => '']
            : ['family' => substr($name, $pos + 1), 'given' => substr($name, 0, $pos)];
    }

    /**
     * @param  list<array{family: string, given: string}>  $authors
     */
    private function apaAuthors(array $authors): string
    {
        $formatted = array_map(function (array $author): string {
            $initials = collect(preg_split('/[\s.]+/', $author['given'], -1, PREG_SPLIT_NO_EMPTY))
                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)).'.')
                ->implode(' ');

            return $initials !== '' ? $author['family'].', '.$initials : $author['family'];
        }, array_slice($authors, 0, 20));

        return match (count($formatted)) {
            0       => '',
            1       => $formatted[0],
            default => implode(', ', array_slice($formatted, 0, -1)).', & '.end($formatted),
        };
    }

    private function endWithPeriod(string $title): string
    {
        return preg_match('/[.?!]$/u', $title) ? $title : $title.'.';
    }

    private function bibEscape(string $value): string
    {
        return strtr($value, ['\\' => '\\textbackslash{}', '&' => '\\&', '%' => '\\%', '$' => '\\$', '#' => '\\#', '_' => '\\_', '{' => '\\{', '}' => '\\}', '~' => '\\textasciitilde{}', '^' => '\\textasciicircum{}']);
    }
}
