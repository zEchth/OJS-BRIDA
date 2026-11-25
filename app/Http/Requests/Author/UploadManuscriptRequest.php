<?php

namespace App\Http\Requests\Author;

use App\Models\SubmissionFile;
use App\Rules\WithinAuthorStorageQuota;
use Illuminate\Foundation\Http\FormRequest;

/** Langkah 2 wizard: berkas naskah utama (mengganti yang lama bila sudah ada). */
class UploadManuscriptRequest extends FormRequest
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
                'mimes:'.implode(',', SubmissionFile::MANUSCRIPT_EXTENSIONS),
                'max:'.SubmissionFile::MANUSCRIPT_MAX_KB,
                new WithinAuthorStorageQuota($this->user()),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas naskah terlebih dahulu.',
            'file.uploaded' => 'Berkas gagal diunggah. Periksa ukurannya (maksimal 20 MB).',
            'file.mimes'    => 'Naskah harus berformat DOCX, DOC, ODT, RTF, atau PDF.',
            'file.max'      => 'Ukuran naskah maksimal 20 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['file' => 'berkas naskah'];
    }
}
