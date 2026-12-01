<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class SubmissionFile extends Model
{
    use HasFactory;

    public const DISK = 's3';

    public const TYPE_MANUSCRIPT = 'manuscript';

    public const TYPE_SUPPLEMENTARY = 'supplementary';

    /** Versi naskah revisi dengan tanda perubahan (Track Changes); opsional, satu per revisi, terlihat reviewer. */
    public const TYPE_TRACKED_CHANGES = 'tracked_changes';

    /** Ekstensi naskah utama; divalidasi dari isi berkas (mimes), bukan nama saja. */
    public const MANUSCRIPT_EXTENSIONS = ['docx', 'doc', 'odt', 'rtf', 'pdf'];

    /** Daftar putih berkas pendukung. SVG, HTML, dan berkas yang dapat dieksekusi sengaja tidak termasuk. */
    public const SUPPLEMENTARY_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'odt', 'rtf', 'txt', 'xls', 'xlsx', 'ods', 'csv',
        'ppt', 'pptx', 'png', 'jpg', 'jpeg', 'tif', 'tiff', 'zip',
    ];

    public const MANUSCRIPT_MAX_KB = 20480;

    public const SUPPLEMENTARY_MAX_KB = 51200;

    public const SUPPLEMENTARY_MAX_COUNT = 10;

    public const REVIEW_ATTACHMENT_MAX_COUNT = 5;

    public const STAGE_SUBMISSION = 'submission';

    public const STAGE_REVIEW = 'review';

    public const STAGE_REVISION = 'revision';

    public const TYPE_REVIEW_ATTACHMENT = 'review_attachment';

    public const STAGE_COPYEDIT = 'copyedit';

    public const TYPE_COPYEDITED = 'copyedited';

    public const COPYEDIT_MAX_COUNT = 10;

    public const GALLEY_MAX_KB = 20480;

    public const GALLEY_MAX_COUNT = 5;

    /** Nomor versi berkas perbaikan Copy Editor setelah author meminta perbaikan (hasil sunting awal = 1). */
    public const COPYEDIT_CORRECTION_VERSION = 2;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visible_to_reviewer' => 'boolean',
            'visible_to_author'   => 'boolean',
            'uploaded_at'         => 'datetime',
        ];
    }

    /** Label berkas dalam konteks revisi. */
    public function revisionLabel(): string
    {
        return match ($this->file_type) {
            self::TYPE_MANUSCRIPT      => 'Naskah revisi',
            self::TYPE_TRACKED_CHANGES => 'Naskah dengan tanda perubahan',
            default                    => 'Berkas pendukung',
        };
    }

    /** Isi atribut accept kolom unggah berkas pendukung dan lampiran review, mis. ".pdf,.doc,...". */
    public static function supplementaryAccept(): string
    {
        return '.'.implode(',.', self::SUPPLEMENTARY_EXTENSIONS);
    }

    /**
     * Nama berkas untuk reviewer, mis. "Naskah utama BR-12.docx": nama asli bisa memuat identitas author (double blind).
     * Ekstensi nama asli dipakai hanya bila dikenal, karena teks sesudah titik terakhir juga bisa berisi nama.
     */
    public function reviewerName(Submission $submission): string
    {
        $label = match (true) {
            $this->file_type === self::TYPE_SUPPLEMENTARY => 'Berkas pendukung '.$this->supplementaryNumber(),
            $this->file_stage === self::STAGE_REVISION    => $this->revisionLabel(),
            default                                       => 'Naskah utama',
        };

        $extension = strtolower(pathinfo($this->file_name, PATHINFO_EXTENSION));

        if (! in_array($extension, [...self::MANUSCRIPT_EXTENSIONS, ...self::SUPPLEMENTARY_EXTENSIONS], true)) {
            $extension = pathinfo($this->storage_path, PATHINFO_EXTENSION);
        }

        return $label.' '.$submission->display_id.($extension !== '' ? '.'.$extension : '');
    }

    /**
     * Nomor urut berkas pendukung di antara semua berkas pendukung setahap (dan serevisi), termasuk yang tidak
     * diteruskan, sehingga nomornya tidak bergeser saat editor menyembunyikan berkas lain.
     */
    private function supplementaryNumber(): int
    {
        return self::query()
            ->where('submission_id', $this->submission_id)
            ->where('file_stage', $this->file_stage)
            ->where('revision_id', $this->revision_id)
            ->where('file_type', self::TYPE_SUPPLEMENTARY)
            ->where('id', '<=', $this->id)
            ->count();
    }

    /**
     * Meneruskan berkas pendukung pilihan editor ke reviewer: yang dipilih menjadi terlihat, sisanya tersembunyi.
     *
     * @param  HasMany<self, Submission>  $supplements  berkas pendukung yang boleh dipilih
     * @param  list<int>  $ids
     * @return bool false (tanpa perubahan) bila ada pilihan di luar daftar itu
     */
    public static function forwardToReviewers(HasMany $supplements, array $ids): bool
    {
        $ids = array_values(array_unique($ids));

        if ((clone $supplements)->whereKey($ids)->count() !== count($ids)) {
            return false;
        }

        (clone $supplements)->update(['visible_to_reviewer' => false]);
        (clone $supplements)->whereKey($ids)->update(['visible_to_reviewer' => true]);

        return true;
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(SubmissionRevision::class, 'revision_id');
    }

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Menyimpan unggahan ke S3 untuk sebuah naskah dan mengembalikan kolom berkas untuk baris database.
     * Nama di S3 selalu UUID dengan ekstensi hasil deteksi isi berkas, bukan nama dari pengguna.
     *
     * @return array{file_name: string, disk: string, storage_path: string, mime_type: ?string, file_size: int}
     */
    public static function storeUpload(Submission $submission, UploadedFile $file): array
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());

        $path = $file->storeAs(
            "journals/{$submission->journal_id}/submissions/{$submission->id}",
            str()->uuid().'.'.$extension,
            ['disk' => self::DISK],
        );

        return [
            'file_name'    => $file->getClientOriginalName(),
            'disk'         => self::DISK,
            'storage_path' => $path,
            'mime_type'    => $file->getMimeType(),
            'file_size'    => $file->getSize(),
        ];
    }

    public function deleteStoredFile(): void
    {
        Storage::disk($this->disk)->delete($this->storage_path);
    }
}
