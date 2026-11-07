<?php

namespace App\Http\Requests\CopyEditor;

use App\Models\SubmissionFile;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Berkas hasil sunting: satu berkas per permintaan, aturan sama dengan naskah utama (tipe dari isi,
 * maksimal 20 MB). Otorisasi lebih dulu dari validasi (403, bukan pesan validasi).
 */
class UploadCopyeditFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('editCopyedit', $this->route('submission'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:'.implode(',', SubmissionFile::MANUSCRIPT_EXTENSIONS), 'max:'.SubmissionFile::MANUSCRIPT_MAX_KB],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas terlebih dahulu.',
            'file.uploaded' => 'Berkas gagal diunggah. Periksa ukurannya (maksimal 20 MB).',
            'file.mimes'    => 'Hasil sunting harus berformat DOCX, DOC, ODT, RTF, atau PDF.',
            'file.max'      => 'Ukuran berkas maksimal 20 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['file' => 'hasil sunting'];
    }
}
