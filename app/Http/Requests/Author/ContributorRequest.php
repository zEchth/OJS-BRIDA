<?php

namespace App\Http\Requests\Author;

use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionFile;
use App\Support\Countries;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Menambah atau mengubah penulis (langkah 3 wizard). */
class ContributorRequest extends FormRequest
{
    /**
     * Otorisasi lebih dulu dari validasi (403). Daftar penulis baru terbuka setelah persyaratan
     * disetujui dan naskah utama diunggah, sama seperti metadata.
     */
    public function authorize(): bool
    {
        /** @var Submission $submission */
        $submission = $this->route('submission');

        return $this->user()->can('update', $submission)
            && $submission->requirements_agreed_at !== null
            && $submission->files()->where('file_type', SubmissionFile::TYPE_MANUSCRIPT)->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Submission $submission */
        $submission = $this->route('submission');
        /** @var SubmissionAuthor|null $contributor */
        $contributor = $this->route('contributor');

        return [
            'author_name' => ['required', 'string', 'max:150'],
            'email'       => [
                'required', 'email:rfc', 'max:255',
                Rule::unique('submission_authors', 'email')
                    ->where('submission_id', $submission->id)
                    ->ignore($contributor?->id),
            ],
            'affiliation' => ['nullable', 'string', 'max:255'],
            'country'     => ['nullable', Rule::in(array_keys(Countries::all()))],
            'orcid'       => ['nullable', 'regex:/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/'],
            'bio'         => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Email ini sudah ada dalam daftar penulis.',
            'orcid.regex'  => 'ORCID harus berformat 0000-0000-0000-0000.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'author_name' => 'nama penulis',
            'email'       => 'email',
            'affiliation' => 'afiliasi',
            'country'     => 'negara',
            'orcid'       => 'ORCID',
            'bio'         => 'biografi',
        ];
    }
}
