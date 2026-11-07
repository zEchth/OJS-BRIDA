<?php

namespace App\Support;

use App\Models\ArticleMetadata;
use App\Models\ProductionFile;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Data tab Produksi di halaman detail naskah sisi editorial: galley, metadata artikel, dan kesiapan
 * dijadwalkan. "Siap dijadwalkan" turunan dari data, bukan status baru.
 */
class ProductionPanel
{
    /**
     * @return array{files: Collection<int, ProductionFile>, metadata: ?ArticleMetadata, canEdit: bool, readiness: array{ready: bool, checks: list<array{label: string, ok: bool}>}, defaultKeywords: string, languages: array<string, string>, licenses: array<string, string>}|null
     */
    public static function for(Submission $submission, User $user): ?array
    {
        if (! $user->can('viewProduction', $submission)) {
            return null;
        }

        $submission->loadMissing('metadata');

        return [
            'files'           => $submission->productionFiles()->get(),
            'metadata'        => $submission->metadata,
            'canEdit'         => $user->can('editProduction', $submission),
            'readiness'       => self::readiness($submission),
            'defaultKeywords' => implode(', ', $submission->keywords ?? []),
            'languages'       => ArticleOptions::languages(),
            'licenses'        => ArticleOptions::licenses(),
        ];
    }

    /**
     * Syarat "siap dijadwalkan": minimal satu galley PDF, bahasa, dan lisensi. DOI sengaja tidak wajib
     * (jurnal tanpa DOI tetap bisa menerbitkan).
     *
     * @return array{ready: bool, checks: list<array{label: string, ok: bool}>}
     */
    public static function readiness(Submission $submission): array
    {
        $metadata = $submission->metadata()->first();

        $checks = [
            ['label' => 'Minimal satu galley PDF', 'ok' => $submission->productionFiles()->where('file_type', 'pdf')->exists()],
            ['label' => 'Bahasa artikel terisi', 'ok' => filled($metadata?->language)],
            ['label' => 'Lisensi terisi', 'ok' => filled($metadata?->license_url)],
        ];

        return ['ready' => collect($checks)->every(fn (array $check) => $check['ok']), 'checks' => $checks];
    }
}
