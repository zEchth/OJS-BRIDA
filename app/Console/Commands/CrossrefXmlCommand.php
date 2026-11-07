<?php

namespace App\Console\Commands;

use App\Models\Submission;
use App\Services\CrossrefXml;
use DOMDocument;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Mencetak XML deposit Crossref satu artikel tanpa mengirimnya ke mana pun (tidak butuh akun Crossref).
 * Dengan --xsd, XML juga divalidasi terhadap skema Crossref yang diunduh sendiri.
 */
#[Signature('crossref:xml {submission : ID naskah} {--output= : Simpan ke berkas, bukan dicetak} {--xsd= : Path berkas crossref5.3.1.xsd untuk validasi skema}')]
#[Description('Cetak XML deposit Crossref untuk satu artikel tanpa mengirimnya')]
class CrossrefXmlCommand extends Command
{
    public function handle(CrossrefXml $xml): int
    {
        $submission = Submission::with(['journal', 'metadata'])->find($this->argument('submission'));

        if ($submission === null) {
            $this->error('Naskah tidak ditemukan.');

            return self::FAILURE;
        }

        $issue = $submission->issueArticle?->issue;

        if ($issue === null || blank($submission->metadata?->doi)) {
            $this->error('Artikel harus sudah masuk edisi dan punya DOI.');

            return self::FAILURE;
        }

        $content = $xml->build($submission, $submission->metadata, $issue, $submission->journal);

        if (filled($this->option('output'))) {
            file_put_contents($this->option('output'), $content);
            $this->info("XML disimpan ke {$this->option('output')}.");
        } else {
            $this->line($content);
        }

        return filled($this->option('xsd')) ? $this->validateAgainstSchema($content, (string) $this->option('xsd')) : self::SUCCESS;
    }

    private function validateAgainstSchema(string $content, string $xsd): int
    {
        if (! is_file($xsd)) {
            $this->error("Berkas skema tidak ditemukan: {$xsd}");

            return self::FAILURE;
        }

        libxml_use_internal_errors(true);
        $document = new DOMDocument;
        $document->loadXML($content);

        if ($document->schemaValidate($xsd)) {
            $this->info('XML sesuai skema.');

            return self::SUCCESS;
        }

        foreach (libxml_get_errors() as $error) {
            $this->error('Baris '.$error->line.': '.trim($error->message));
        }
        libxml_clear_errors();

        return self::FAILURE;
    }
}
