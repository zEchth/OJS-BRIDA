<?php

namespace App\Http\Requests\Reviewer;

use App\Models\SubmissionFile;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Satu lampiran review per permintaan (batas unggah PHP/nginx 55 MB). Otorisasi lebih dulu dari validasi:
 * review milik orang lain atau jurnal lain = 404, selebihnya diputuskan Policy (403).
 */
class UploadReviewAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $review  = $this->route('review');
        $journal = $this->route('journal');

        abort_unless(
            $review->reviewer_id === $this->user()->id && $review->round->submission->journal_id === $journal->id,
            404
        );

        return $this->user()->can('manageAttachments', $review);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:'.implode(',', SubmissionFile::SUPPLEMENTARY_EXTENSIONS), 'max:'.SubmissionFile::SUPPLEMENTARY_MAX_KB],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas lampiran terlebih dahulu.',
            'file.uploaded' => 'Berkas gagal diunggah. Periksa ukurannya (maksimal 50 MB).',
            'file.mimes'    => 'Format lampiran tidak diizinkan. Gunakan dokumen (PDF, DOC, DOCX, ODT, RTF, TXT), tabel, presentasi, gambar, atau ZIP.',
            'file.max'      => 'Ukuran lampiran maksimal 50 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['file' => 'lampiran'];
    }
}
