<?php

namespace App\Http\Requests\Editorial;

use App\Models\SubmissionFile;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Galley PDF: satu berkas per permintaan; tipe dari isi berkas. Otorisasi lebih dulu dari validasi
 * (403, bukan pesan validasi).
 */
class UploadGalleyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('editProduction', $this->route('submission'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file'       => ['required', 'file', 'mimes:pdf', 'max:'.SubmissionFile::GALLEY_MAX_KB],
            'label'      => ['nullable', 'string', 'max:50'],
            'replace_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas PDF terlebih dahulu.',
            'file.uploaded' => 'Berkas gagal diunggah. Periksa ukurannya (maksimal 20 MB).',
            'file.mimes'    => 'Galley harus berformat PDF.',
            'file.max'      => 'Ukuran galley maksimal 20 MB.',
            'label.max'     => 'Label maksimal 50 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['file' => 'galley', 'label' => 'label'];
    }
}
