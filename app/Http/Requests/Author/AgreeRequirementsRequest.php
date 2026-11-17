<?php

namespace App\Http\Requests\Author;

use App\Models\Submission;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/** Langkah 1 wizard: semua butir persyaratan wajib yang aktif, dan lisensi jurnal bila ditetapkan, harus dicentang. */
class AgreeRequirementsRequest extends FormRequest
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
        return [
            'agreed'   => ['nullable', 'array'],
            'agreed.*' => ['integer'],
        ] + ($this->route('submission')->journal->licenseName() !== null ? ['agree_license' => ['accepted']] : []);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'agree_license.accepted' => 'Setujui lisensi artikel jurnal ini sebelum melanjutkan.',
        ];
    }

    /**
     * Butir wajib dihitung dari data saat ini di server, bukan dari yang dikirim browser.
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            /** @var Submission $submission */
            $submission = $this->route('submission');

            $agreed = array_map('intval', (array) $this->input('agreed', []));

            $missing = $submission->journal->submissionRequirements()
                ->where('is_active', true)
                ->where('is_required', true)
                ->whereNotIn('id', $agreed)
                ->exists();

            if ($missing) {
                $validator->errors()->add('agreed', 'Centang semua persyaratan wajib sebelum melanjutkan.');
            }
        }];
    }
}
