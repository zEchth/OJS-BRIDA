<?php

namespace App\Http\Requests\Author;

use App\Models\SubmissionFile;
use App\Rules\WithinAuthorStorageQuota;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Berkas draft revisi: satu berkas per permintaan (batas unggah PHP/nginx 55 MB). Otorisasi lebih dulu
 * dari validasi (403, bukan pesan validasi). `kind` dari URL: manuscript, tracked_changes (aturan sama dengan naskah), atau supplementary.
 */
class UploadRevisionFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('revise', $this->route('submission'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $manuscript = $this->isManuscriptLike();

        return [
            'file' => [
                'required',
                'file',
                'mimes:'.implode(',', $manuscript ? SubmissionFile::MANUSCRIPT_EXTENSIONS : SubmissionFile::SUPPLEMENTARY_EXTENSIONS),
                'max:'.($manuscript ? SubmissionFile::MANUSCRIPT_MAX_KB : SubmissionFile::SUPPLEMENTARY_MAX_KB),
                new WithinAuthorStorageQuota($this->user()),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $manuscript = $this->isManuscriptLike();

        return [
            'file.required' => 'Pilih berkas terlebih dahulu.',
            'file.uploaded' => 'Berkas gagal diunggah. Periksa ukurannya (maksimal '.($manuscript ? '20' : '50').' MB).',
            'file.mimes'    => $manuscript
                ? ($this->route('kind') === 'tracked_changes' ? 'Naskah dengan tanda perubahan' : 'Naskah revisi').' harus berformat DOCX, DOC, ODT, RTF, atau PDF.'
                : 'Format berkas pendukung tidak diizinkan. Gunakan dokumen, tabel, presentasi, gambar, atau ZIP.',
            'file.max' => 'Ukuran berkas maksimal '.($manuscript ? '20' : '50').' MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['file' => match ($this->route('kind')) {
            'manuscript'      => 'naskah revisi',
            'tracked_changes' => 'naskah dengan tanda perubahan',
            default           => 'berkas pendukung',
        }];
    }

    private function isManuscriptLike(): bool
    {
        return in_array($this->route('kind'), ['manuscript', 'tracked_changes'], true);
    }
}
