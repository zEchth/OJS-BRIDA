<?php

namespace App\Services;

use App\Models\ArticleMetadata;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Support\ArticleUrl;
use App\Support\ReferenceList;
use App\Support\Wita;
use Carbon\CarbonInterface;
use DOMDocument;
use DOMElement;
use DOMText;
use Illuminate\Support\Carbon;

/** Pembentuk XML `doi_batch` Crossref (skema 5.3.1) untuk satu artikel jurnal. */
class CrossrefXml
{
    private const NAMESPACE = 'http://www.crossref.org/schema/5.3.1';

    private const ACCESS_INDICATORS = 'http://www.crossref.org/AccessIndicators.xsd';

    private const JATS = 'http://www.ncbi.nlm.nih.gov/JATS1';

    private DOMDocument $document;

    public function build(Submission $submission, ArticleMetadata $metadata, Issue $issue, Journal $journal): string
    {
        $this->document               = new DOMDocument('1.0', 'UTF-8');
        $this->document->formatOutput = true;

        $root = $this->document->createElementNS(self::NAMESPACE, 'doi_batch');
        $root->setAttribute('version', '5.3.1');
        $root->setAttributeNS('http://www.w3.org/2001/XMLSchema-instance', 'xsi:schemaLocation', self::NAMESPACE.' https://www.crossref.org/schemas/crossref5.3.1.xsd');
        $this->document->appendChild($root);

        $timestamp = Carbon::now();
        $head      = $this->add($root, 'head');
        $this->add($head, 'doi_batch_id', "ojs-{$journal->id}-{$submission->id}-{$timestamp->format('YmdHis')}");
        $this->add($head, 'timestamp', $timestamp->format('YmdHis'));
        $depositor = $this->add($head, 'depositor');
        $this->add($depositor, 'depositor_name', $journal->publisher ?: $journal->name);
        $this->add($depositor, 'email_address', $journal->contact_email);
        $this->add($head, 'registrant', $journal->publisher ?: $journal->name);

        $body    = $this->add($root, 'body');
        $element = $this->add($body, 'journal');

        $this->journalMetadata($element, $journal, $metadata);
        $this->issueMetadata($element, $issue);
        $this->article($element, $submission, $metadata, $issue, $journal);

        return (string) $this->document->saveXML();
    }

    /** Deposit memerlukan minimal satu ISSN: XML ini tidak memuat DOI tingkat jurnal sebagai penggantinya. */
    public function hasIssn(Journal $journal): bool
    {
        return $this->issn($journal->issn) !== null || $this->issn($journal->eissn) !== null;
    }

    private function journalMetadata(DOMElement $parent, Journal $journal, ArticleMetadata $metadata): void
    {
        $element = $this->add($parent, 'journal_metadata');
        $element->setAttribute('language', $this->language($metadata));
        $this->add($element, 'full_title', $journal->name);

        if (filled($journal->abbreviation)) {
            $this->add($element, 'abbrev_title', $journal->abbreviation);
        }

        foreach ([['issn', 'print'], ['eissn', 'electronic']] as [$column, $mediaType]) {
            $issn = $this->issn($journal->{$column});

            if ($issn !== null) {
                $this->add($element, 'issn', $issn)->setAttribute('media_type', $mediaType);
            }
        }
    }

    private function issueMetadata(DOMElement $parent, Issue $issue): void
    {
        $element = $this->add($parent, 'journal_issue');
        $this->publicationDate($element, $issue);
        $this->add($this->add($element, 'journal_volume'), 'volume', (string) $issue->volume);
        $this->add($element, 'issue', (string) $issue->number);
    }

    private function article(DOMElement $parent, Submission $submission, ArticleMetadata $metadata, Issue $issue, Journal $journal): void
    {
        $article = $this->add($parent, 'journal_article');
        $article->setAttribute('publication_type', 'full_text');
        $article->setAttribute('language', $this->language($metadata));

        $titles = $this->add($article, 'titles');
        $this->add($titles, 'title', $submission->title);

        if (filled($submission->subtitle)) {
            $this->add($titles, 'subtitle', $submission->subtitle);
        }

        $authors = $submission->contributors()->where('contributor_role', 'author')->orderBy('author_order')->get();

        if ($authors->isNotEmpty()) {
            $contributors = $this->add($article, 'contributors');

            foreach ($authors->values() as $index => $author) {
                $this->person($contributors, $author, $index === 0);
            }
        }

        $this->articleAbstract($article, $submission);
        $this->publicationDate($article, $issue);

        $articleLink = $issue->articles()->where('submission_id', $submission->id)->first();

        if (filled($articleLink?->page_start)) {
            $pages = $this->add($article, 'pages');
            $this->add($pages, 'first_page', (string) $articleLink->page_start);

            if (filled($articleLink->page_end)) {
                $this->add($pages, 'last_page', (string) $articleLink->page_end);
            }
        }

        $this->accessIndicators($article, $metadata, $issue);

        $doiData = $this->add($article, 'doi_data');
        $this->add($doiData, 'doi', (string) $metadata->doi);
        $this->add($doiData, 'resource', ArticleUrl::for($submission));

        $this->citationList($article, $metadata);
    }

    /** Abstrak dalam format JATS; paragraf dipisahkan baris kosong. Dilewati bila abstrak kosong. */
    private function articleAbstract(DOMElement $parent, Submission $submission): void
    {
        $paragraphs = array_filter(array_map(
            fn (string $paragraph): string => trim((string) preg_replace('/\s+/u', ' ', $paragraph)),
            preg_split('/\R\s*\R/u', (string) $submission->abstract) ?: []
        ), fn (string $paragraph): bool => $paragraph !== '');

        if ($paragraphs === []) {
            return;
        }

        $abstract = $this->document->createElementNS(self::JATS, 'jats:abstract');
        $parent->appendChild($abstract);

        foreach ($paragraphs as $paragraph) {
            $element = $this->document->createElementNS(self::JATS, 'jats:p');
            $element->appendChild($this->text($paragraph));
            $abstract->appendChild($element);
        }
    }

    /** Daftar pustaka: tiap rujukan dikirim apa adanya, ditambah DOI-nya bila tertulis. Dilewati bila kosong. */
    private function citationList(DOMElement $parent, ArticleMetadata $metadata): void
    {
        $entries = ReferenceList::entries($metadata->references_text);

        if ($entries === []) {
            return;
        }

        $list = $this->add($parent, 'citation_list');

        foreach ($entries as $index => $entry) {
            $citation = $this->add($list, 'citation');
            $citation->setAttribute('key', 'ref'.($index + 1));

            $doi = ReferenceList::doi($entry);

            if ($doi !== null) {
                $this->add($citation, 'doi', $doi);
            }

            $this->add($citation, 'unstructured_citation', $entry);
        }
    }

    /**
     * Lisensi artikel (AccessIndicators): semua jurnal open access, jadi artikel bebas dibaca dan lisensinya berlaku
     * untuk versi terbit (vor) sejak tanggal terbit edisi. Dilewati bila lisensi belum terisi.
     */
    private function accessIndicators(DOMElement $parent, ArticleMetadata $metadata, Issue $issue): void
    {
        if (blank($metadata->license_url)) {
            return;
        }

        $program = $this->document->createElementNS(self::ACCESS_INDICATORS, 'ai:program');
        $program->setAttribute('name', 'AccessIndicators');
        $parent->appendChild($program);

        $start = $this->publishedAt($issue)?->format('Y-m-d');

        $free    = $this->document->createElementNS(self::ACCESS_INDICATORS, 'ai:free_to_read');
        $license = $this->document->createElementNS(self::ACCESS_INDICATORS, 'ai:license_ref');
        $license->appendChild($this->document->createTextNode((string) $metadata->license_url));
        $license->setAttribute('applies_to', 'vor');

        if ($start !== null) {
            $free->setAttribute('start_date', $start);
            $license->setAttribute('start_date', $start);
        }

        $program->appendChild($free);
        $program->appendChild($license);
    }

    private function person(DOMElement $parent, SubmissionAuthor $author, bool $first): void
    {
        $person = $this->add($parent, 'person_name');
        $person->setAttribute('sequence', $first ? 'first' : 'additional');
        $person->setAttribute('contributor_role', 'author');

        $name = trim(preg_replace('/\s+/', ' ', $author->author_name));
        $pos  = strrpos($name, ' ');

        if ($pos !== false) {
            $this->add($person, 'given_name', substr($name, 0, $pos));
        }

        $this->add($person, 'surname', $pos !== false ? substr($name, $pos + 1) : $name);

        if (filled($author->affiliation)) {
            $affiliations = $this->add($person, 'affiliations');
            $this->add($this->add($affiliations, 'institution'), 'institution_name', $author->affiliation);
        }

        if (preg_match('/(\d{4}-\d{4}-\d{4}-\d{3}[\dX])/i', (string) $author->orcid, $match)) {
            $this->add($person, 'ORCID', 'https://orcid.org/'.strtoupper($match[1]));
        }
    }

    /** Tanggal terbit sebenarnya (WITA); tahun edisi hanya dipakai bila edisi belum punya tanggal terbit. */
    private function publicationDate(DOMElement $parent, Issue $issue): void
    {
        $date = $this->add($parent, 'publication_date');
        $date->setAttribute('media_type', 'online');

        $published = $this->publishedAt($issue);

        if ($published !== null) {
            $this->add($date, 'month', $published->format('m'));
            $this->add($date, 'day', $published->format('d'));
        }

        $this->add($date, 'year', $published?->format('Y') ?? (string) $issue->year);
    }

    private function publishedAt(Issue $issue): ?CarbonInterface
    {
        return $issue->published_at?->copy()->setTimezone(Wita::TIMEZONE);
    }

    private function language(ArticleMetadata $metadata): string
    {
        return filled($metadata->language) ? (string) $metadata->language : 'id';
    }

    /** Crossref meminta ISSN berbentuk 1234-5678. */
    private function issn(?string $value): ?string
    {
        $digits = strtoupper(preg_replace('/[^0-9X]/i', '', (string) $value));

        return strlen($digits) === 8 ? substr($digits, 0, 4).'-'.substr($digits, 4) : null;
    }

    private function add(DOMElement $parent, string $name, ?string $value = null): DOMElement
    {
        $child = $this->document->createElementNS(self::NAMESPACE, $name);

        if ($value !== null) {
            $child->appendChild($this->text($value));
        }

        $parent->appendChild($child);

        return $child;
    }

    /** Karakter kontrol (sering terbawa dari salin-tempel PDF) tidak sah di XML dan dibuang. */
    private function text(string $value): DOMText
    {
        $valid = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value);

        return $this->document->createTextNode($valid ?? $value);
    }
}
