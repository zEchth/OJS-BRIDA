<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use Illuminate\Support\Str;

/**
 * Pembaca hasil proses deposit Crossref (`doi_batch_diagnostic`). `Success` dan `Warning` (mis. terdaftar dengan
 * konflik) berarti DOI terdaftar, `Failure` berarti ditolak.
 */
class CrossrefDiagnostic
{
    /**
     * Keputusan Crossref untuk satu DOI. Null bila balasan bukan hasil yang sudah selesai (masih diantrekan,
     * tidak dikenal, atau tidak memuat DOI ini tanpa ada kegagalan).
     *
     * @return array{registered: bool, message: string}|null
     */
    public function read(string $body, string $doi): ?array
    {
        $document = $this->parse($body);
        $root     = $document?->documentElement;

        if ($root?->nodeName !== 'doi_batch_diagnostic' || ! in_array($root->getAttribute('status'), ['', 'completed'], true)) {
            return null;
        }

        $failure = null;

        foreach ($root->getElementsByTagName('record_diagnostic') as $record) {
            $status  = $record->getAttribute('status');
            $message = Str::limit($this->text($record, 'msg'), 500);

            if (strcasecmp($this->text($record, 'doi'), $doi) === 0) {
                return match ($status) {
                    'Success' => ['registered' => true, 'message' => ''],
                    'Warning' => ['registered' => true, 'message' => "(peringatan Crossref: {$message})"],
                    'Failure' => ['registered' => false, 'message' => $message],
                    default   => null,
                };
            }

            // Kegagalan memproses berkas (mis. XML tidak sah) dilaporkan tanpa DOI
            if ($status === 'Failure' && $this->text($record, 'doi') === '') {
                $failure ??= ['registered' => false, 'message' => $message];
            }
        }

        return $failure;
    }

    private function parse(string $body): ?DOMDocument
    {
        if (trim($body) === '') {
            return null;
        }

        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument;
        $loaded   = $document->loadXML($body, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $loaded ? $document : null;
    }

    private function text(DOMElement $parent, string $name): string
    {
        return trim((string) $parent->getElementsByTagName($name)->item(0)?->textContent);
    }
}
