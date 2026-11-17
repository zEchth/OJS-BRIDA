<?php

namespace App\Services;

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\ArticleMetadata;
use App\Models\ProductionFile;
use App\Models\ProductionProof;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Production oleh Section Editor yang bertugas atau EIC: galley PDF dan metadata artikel. Setiap aksi
 * berjalan dalam satu transaksi dengan baris naskah terkunci. Perubahan hanya diizinkan sebelum artikel terbit.
 */
class ProductionManager
{
    /**
     * Menambah galley PDF, atau mengganti galley yang ada bila `$replaceId` diberikan.
     *
     * @throws ProductionBlockedException
     */
    public function addGalley(Submission $submission, User $actor, UploadedFile $upload, ?string $label, ?int $replaceId = null): ProductionFile
    {
        $stored  = null;
        $replace = null;

        try {
            $galley = DB::transaction(function () use ($submission, $actor, $upload, $label, $replaceId, &$stored, &$replace): ProductionFile {
                $locked = $this->lock($submission, $actor);
                $proof  = $this->guardGalleysUnlocked($locked);

                $existing = $locked->productionFiles()->lockForUpdate()->get();
                $target   = $replaceId !== null ? $existing->firstWhere('id', $replaceId) : null;

                if ($replaceId !== null && $target === null) {
                    throw new ProductionBlockedException('Galley yang akan diganti tidak ditemukan.', 'replace_id');
                }

                if ($target === null && $existing->count() >= SubmissionFile::GALLEY_MAX_COUNT) {
                    throw new ProductionBlockedException('Galley maksimal '.SubmissionFile::GALLEY_MAX_COUNT.'. Hapus salah satu untuk menambah yang baru.', 'file');
                }

                $file   = SubmissionFile::storeUpload($locked, $upload);
                $stored = $file;

                $attributes = [
                    'file_name'    => $file['file_name'],
                    'disk'         => $file['disk'],
                    'storage_path' => $file['storage_path'],
                    'file_size'    => $file['file_size'],
                    'label'        => filled($label) ? trim($label) : ($target?->label ?? 'PDF'),
                    'uploaded_by'  => $actor->id,
                ];

                if ($target !== null) {
                    $replace = ['disk' => $target->disk, 'storage_path' => $target->storage_path];
                    $target->update($attributes);
                    $galley = $target;
                } else {
                    $galley = ProductionFile::create($attributes + [
                        'submission_id' => $locked->id,
                        'file_type'     => ProductionFile::TYPE_PDF,
                        'is_public'     => true,
                    ]);
                }

                // Perbaikan yang diminta author dianggap dikerjakan saat galley diperbarui
                if ($proof?->needsCorrection()) {
                    $proof->update(['revised_at' => now()]);
                }

                $this->log($locked, $actor, 'production_galley_added', $galley->label.' · '.$galley->file_name, ['production_file_id' => $galley->id, 'replaced' => $target !== null]);

                return $galley;
            });
        } catch (Throwable $e) {
            if ($stored !== null) {
                Storage::disk($stored['disk'])->delete($stored['storage_path']);
            }

            throw $e;
        }

        // Objek lama dihapus setelah commit agar kegagalan transaksi tidak meninggalkan baris tanpa berkas
        if ($replace !== null) {
            Storage::disk($replace['disk'])->delete($replace['storage_path']);
        }

        return $galley;
    }

    /**
     * @throws ProductionBlockedException
     */
    public function removeGalley(Submission $submission, User $actor, ProductionFile $galley): void
    {
        $removed = DB::transaction(function () use ($submission, $actor, $galley): ProductionFile {
            $locked = $this->lock($submission, $actor);
            $this->guardGalleysUnlocked($locked);
            $current = $locked->productionFiles()->whereKey($galley->id)->lockForUpdate()->first();

            if ($current === null) {
                throw new ProductionBlockedException('Galley ini tidak ditemukan pada naskah ini.');
            }

            $current->delete();
            $this->log($locked, $actor, 'production_galley_removed', $current->label.' · '.$current->file_name, ['production_file_id' => $current->id]);

            return $current;
        });

        $removed->deleteStoredFile();
    }

    /**
     * Menyimpan metadata artikel. DOI yang sudah terdaftar di Crossref tidak diubah. Lisensi yang disetujui
     * author saat mengirim naskah selalu dipakai; isian lisensi hanya berlaku untuk naskah tanpa lisensi
     * tersetujui (jurnal belum menetapkan lisensi saat naskah dikirim).
     *
     * @param  array{keywords?: ?string, language?: ?string, license_url?: ?string, references_text?: ?string, doi?: ?string}  $data
     *
     * @throws ProductionBlockedException
     */
    public function saveMetadata(Submission $submission, User $actor, array $data): ArticleMetadata
    {
        return DB::transaction(function () use ($submission, $actor, $data): ArticleMetadata {
            $locked   = $this->lock($submission, $actor);
            $metadata = ArticleMetadata::where('submission_id', $locked->id)->lockForUpdate()->first() ?? new ArticleMetadata(['submission_id' => $locked->id]);

            $attributes = [
                'keywords'        => filled($data['keywords'] ?? null) ? trim($data['keywords']) : null,
                'language'        => filled($data['language'] ?? null) ? $data['language'] : null,
                'license_url'     => $locked->license_url ?? (filled($data['license_url'] ?? null) ? $data['license_url'] : null),
                'references_text' => filled($data['references_text'] ?? null) ? trim($data['references_text']) : null,
            ];

            if (! $metadata->isDoiLocked()) {
                $attributes['doi'] = filled($data['doi'] ?? null) ? trim($data['doi']) : null;
            }

            $metadata->fill($attributes)->save();

            $this->log($locked, $actor, 'production_metadata_saved', null, ['article_metadata_id' => $metadata->id]);

            return $metadata;
        });
    }

    /**
     * Galley tidak boleh berubah selagi author memeriksanya atau setelah disetujui, supaya yang disetujui
     * sama dengan yang terbit. Mengembalikan proof (atau null bila belum dikirim).
     *
     * @throws ProductionBlockedException
     */
    private function guardGalleysUnlocked(Submission $locked): ?ProductionProof
    {
        $proof = ProductionProof::where('submission_id', $locked->id)->lockForUpdate()->first();

        if ($proof?->isAwaitingAuthor()) {
            throw new ProductionBlockedException('Galley sedang diperiksa author dan tidak dapat diubah sampai author menjawab.');
        }

        if ($proof?->isApproved()) {
            throw new ProductionBlockedException('Galley sudah disetujui author dan tidak dapat diubah lagi.');
        }

        return $proof;
    }

    /**
     * Mengunci naskah dan memeriksa ulang penjaga di dalam transaksi: SE yang bertugas atau EIC (bukan
     * penulis naskah), dan naskah belum terbit.
     *
     * @throws ProductionBlockedException
     */
    private function lock(Submission $submission, User $actor): Submission
    {
        $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
        $fresh  = $actor->fresh();

        $isEic           = $fresh?->hasRole(RoleSlug::Eic, $locked->journal) ?? false;
        $isSectionEditor = $locked->section_editor_id === $actor->id && ($fresh?->hasRole(RoleSlug::SectionEditor, $locked->journal) ?? false);

        if ((! $isEic && ! $isSectionEditor) || $locked->isWrittenBy($actor)) {
            throw new ProductionBlockedException('Anda tidak berwenang mengelola produksi naskah ini.');
        }

        if (! in_array($locked->status, [SubmissionStatus::InProduction, SubmissionStatus::Scheduled], true)) {
            throw new ProductionBlockedException('Produksi hanya dapat diubah sebelum artikel terbit.');
        }

        return $locked;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function log(Submission $submission, User $actor, string $action, ?string $description, array $meta): void
    {
        SubmissionLog::create([
            'submission_id' => $submission->id,
            'user_id'       => $actor->id,
            'action'        => $action,
            'description'   => $description,
            'meta'          => $meta,
        ]);
    }
}
