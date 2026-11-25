<?php

namespace App\Rules;

use App\Models\SubmissionFile;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Berkas yang diunggah author tidak boleh membuat total berkas yang pernah ia unggah melampaui kuota
 * (config drafts.author_quota_mb). Membatasi penimbunan berkas di penyimpanan bersama oleh akun yang
 * mendaftar sendiri (temuan audit F06).
 */
class WithinAuthorStorageQuota implements ValidationRule
{
    public function __construct(private readonly User $user) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        $quotaBytes = (int) config('drafts.author_quota_mb') * 1024 * 1024;
        $usedBytes  = (int) SubmissionFile::where('uploaded_by', $this->user->id)->sum('file_size');

        if ($usedBytes + (int) $value->getSize() > $quotaBytes) {
            $fail('Kuota penyimpanan berkas Anda ('.config('drafts.author_quota_mb').' MB) sudah penuh. Hapus berkas atau draft yang tidak dipakai, atau hubungi pengelola jurnal.');
        }
    }
}
