<?php

namespace App\Http\Requests;

use App\Models\Journal;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pengaturan Crossref jurnal. Kata sandi kosong berarti tidak diubah; centang hapus untuk menghapusnya.
 * Mode produksi mewajibkan prefix, username, dan kata sandi (baru atau yang sudah tersimpan).
 */
class CrossrefSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['clear_password' => $this->boolean('clear_password')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'doi_prefix'        => ['nullable', 'regex:/^10\.\d{4,9}$/'],
            'crossref_username' => ['nullable', 'string', 'max:100'],
            'crossref_password' => ['nullable', 'string', 'max:200'],
            'clear_password'    => ['boolean'],
            'crossref_mode'     => ['required', Rule::in(['test', 'production'])],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('crossref_mode') !== 'production') {
                    return;
                }

                /** @var Journal $journal */
                $journal     = $this->route('journal');
                $hasPassword = filled($this->input('crossref_password')) || (filled($journal->crossref_password) && ! $this->boolean('clear_password'));

                if (blank($this->input('doi_prefix')) || blank($this->input('crossref_username')) || ! $hasPassword) {
                    $validator->errors()->add('crossref_mode', 'Mode produksi memerlukan prefix DOI, username, dan kata sandi Crossref.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'doi_prefix.regex'       => 'Prefix DOI harus berformat 10.xxxx, misalnya 10.12345.',
            'crossref_mode.required' => 'Pilih mode uji atau produksi.',
            'crossref_mode.in'       => 'Pilih mode uji atau produksi.',
            'crossref_username.max'  => 'Username maksimal 100 karakter.',
            'crossref_password.max'  => 'Kata sandi maksimal 200 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['doi_prefix' => 'prefix DOI', 'crossref_username' => 'username', 'crossref_password' => 'kata sandi', 'crossref_mode' => 'mode'];
    }
}
