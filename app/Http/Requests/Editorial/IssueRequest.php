<?php

namespace App\Http\Requests\Editorial;

use App\Models\Issue;
use App\Models\Journal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Edisi baru atau perubahan edisi. Otorisasi lebih dulu dari validasi (403, bukan pesan validasi).
 * Kombinasi volume, nomor, dan tahun harus unik dalam satu jurnal.
 */
class IssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        $issue = $this->route('issue');

        return $issue instanceof Issue
            ? $this->user()->can('update', $issue)
            : $this->user()->can('create', [Issue::class, $this->route('journal')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Journal $journal */
        $journal = $this->route('journal');
        $issue   = $this->route('issue');

        return [
            'volume' => ['required', 'string', 'max:50'],
            'number' => [
                'required', 'string', 'max:50',
                Rule::unique('issues', 'number')
                    ->where(fn ($query) => $query->where('journal_id', $journal->id)->where('volume', $this->input('volume'))->where('year', $this->input('year')))
                    ->ignore($issue instanceof Issue ? $issue->id : null),
            ],
            'year'        => ['required', 'integer', 'between:1900,2100'],
            'title'       => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'volume.required' => 'Volume wajib diisi.',
            'number.required' => 'Nomor wajib diisi.',
            'number.unique'   => 'Edisi dengan volume, nomor, dan tahun ini sudah ada di jurnal ini.',
            'year.required'   => 'Tahun wajib diisi.',
            'year.integer'    => 'Tahun harus berupa angka.',
            'year.between'    => 'Tahun harus antara 1900 dan 2100.',
            'title.max'       => 'Judul edisi maksimal 255 karakter.',
            'description.max' => 'Deskripsi maksimal 5000 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['volume' => 'volume', 'number' => 'nomor', 'year' => 'tahun', 'title' => 'judul edisi', 'description' => 'deskripsi'];
    }
}
