<?php

namespace App\Http\Requests\Author;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Mengubah langkah 0 pada draft. Jurnal terkunci sejak draft dibuat, jadi hanya seksi dan jenis naskah
 * yang bisa diubah; `journal_id` dari permintaan tidak pernah dibaca.
 */
class UpdateSubmissionRequest extends FormRequest
{
    /** Otorisasi lebih dulu dari validasi: pengguna yang tidak berhak mendapat 403, bukan pesan validasi. */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('submission'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Submission $submission */
        $submission = $this->route('submission');

        return [
            'section_id' => [
                'required',
                Rule::exists('sections', 'id')->where('journal_id', $submission->journal_id)->where('is_active', true),
            ],
            'manuscript_type_id' => [
                'required',
                Rule::exists('manuscript_types', 'id')->where('journal_id', $submission->journal_id)->where('is_active', true),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'section_id.exists'         => 'Seksi yang dipilih tidak tersedia di jurnal ini.',
            'manuscript_type_id.exists' => 'Jenis naskah yang dipilih tidak tersedia di jurnal ini.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['section_id' => 'seksi', 'manuscript_type_id' => 'jenis naskah'];
    }
}
