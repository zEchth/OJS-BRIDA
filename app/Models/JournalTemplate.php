<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class JournalTemplate extends Model
{
    use HasFactory;

    public const DISK = 's3';

    /** Ekstensi berkas template yang diterima. */
    public const EXTENSIONS = ['docx', 'doc', 'odt', 'rtf', 'pdf'];

    public const MAX_SIZE_KB = 10240;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Template berupa tautan (mis. Google Docs), bukan berkas unggahan. */
    public function isLink(): bool
    {
        return filled($this->url);
    }

    /** Alamat untuk pembaca: tautan langsung, atau rute unduh untuk berkas. */
    public function publicUrl(Journal $journal): string
    {
        return $this->isLink() ? $this->url : route('journal.template.download', [$journal, $this]);
    }

    /** Teks pendamping di daftar: domain tautan atau nama berkas. */
    public function sourceLabel(): string
    {
        return $this->isLink() ? (string) parse_url($this->url, PHP_URL_HOST) : (string) $this->file_name;
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function manuscriptType(): BelongsTo
    {
        return $this->belongsTo(ManuscriptType::class);
    }

    /**
     * Menyimpan berkas ke S3 dan mengembalikan kolom berkas untuk disimpan di baris ini.
     *
     * @return array{file_name: string, disk: string, storage_path: string, mime_type: ?string, file_size: int}
     */
    public static function storeUpload(Journal $journal, UploadedFile $file): array
    {
        $path = $file->storeAs(
            "journals/{$journal->id}/templates",
            str()->uuid().'.'.strtolower($file->getClientOriginalExtension()),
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
        if ($this->storage_path) {
            Storage::disk($this->disk)->delete($this->storage_path);
        }
    }
}
