<?php

namespace App\Http\Requests\Author;

use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Rules\WithinAuthorStorageQuota;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Langkah 2 wizard: satu berkas pendukung per permintaan (batas permintaan PHP/nginx 55 MB,
 * sehingga beberapa berkas sekaligus bisa membuat seluruh unggahan hilang diam-diam).
 */
class UploadSupplementaryRequest extends FormRequest
{
    /**
     * Otorisasi lebih dulu dari validasi (403, bukan pesan validasi). Persyaratan harus sudah disetujui,
     * sehingga langkah ini tidak bisa dilewati dengan mengirim langsung ke endpoint.
     */
    public function authorize(): bool
    {
        $submission = $this->route('submission');

        return $this->user()->can('update', $submission) && $submission->requirements_agreed_at !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimes:'.implode(',', SubmissionFile::SUPPLEMENTARY_EXTENSIONS),
                'max:'.SubmissionFile::SUPPLEMENTARY_MAX_KB,
                new WithinAuthorStorageQuota($this->user()),
            ],
        ];
    }

    /**
     * @return array<callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            /** @var Submission $submission */
            $submission = $this->route('submission');

            $count = $submission->files()->where('file_type', SubmissionFile::TYPE_SUPPLEMENTARY)->count();

            if ($count >= SubmissionFile::SUPPLEMENTARY_MAX_COUNT) {
                $validator->errors()->add('file', 'Berkas pendukung maksimal '.SubmissionFile::SUPPLEMENTARY_MAX_COUNT.'. Hapus salah satu untuk menambah yang baru.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas pendukung terlebih dahulu.',
            'file.uploaded' => 'Berkas gagal diunggah. Periksa ukurannya (maksimal 50 MB).',
            'file.mimes'    => 'Format berkas pendukung tidak diizinkan. Gunakan dokumen (PDF, DOC, DOCX, ODT, RTF, TXT), tabel (XLS, XLSX, ODS, CSV), presentasi (PPT, PPTX), gambar (PNG, JPG, TIF), atau ZIP.',
            'file.max'      => 'Ukuran berkas pendukung maksimal 50 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['file' => 'berkas pendukung'];
    }
}
