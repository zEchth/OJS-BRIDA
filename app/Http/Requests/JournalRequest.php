<?php
// JournalRequest.php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class JournalRequest extends FormRequest
{
    /** Akses dijaga oleh middleware role:system_admin pada route. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'allow_author_self_register' => $this->boolean('allow_author_self_register'),
            'is_featured'                => $this->boolean('is_featured'),
            // Slug dari input, atau dibuat otomatis dari nama bila dikosongkan
            'slug'                       => Str::slug((string) ($this->input('slug') ?: $this->input('name'))),
        ]);
    }

    public function rules(): array
    {
        $journal = $this->route('journal');

        return [
            'name'                       => ['required', 'string', 'max:150'],
            'abbreviation'               => ['nullable', 'string', 'max:30'],
            'slug'                       => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('journals', 'slug')->ignore($journal)],
            'issn'                       => ['nullable', 'string', 'max:50'],
            'eissn'                      => ['nullable', 'string', 'max:50'],
            'accreditation'              => ['nullable', Rule::in(['SINTA 1', 'SINTA 2', 'SINTA 3', 'SINTA 4', 'SINTA 5', 'SINTA 6'])],
            'publisher'                  => ['nullable', 'string', 'max:150'],
            'description'                => ['nullable', 'string', 'max:3000'],
            'focus_scope'                => ['nullable', 'string', 'max:5000'],
            'contact_email'              => ['required', 'email', 'max:100'],
            'website'                    => ['nullable', 'url', 'max:255'],
            'doi_prefix'                 => ['nullable', 'regex:/^10\.\d{4,9}$/'],
            'access_policy'              => ['required', Rule::in(['open_access', 'delayed_open_access', 'subscription'])],
            'review_type'                => ['required', Rule::in(['double_blind', 'single_blind', 'open'])],
            'allow_author_self_register' => ['boolean'],
            'is_featured'                => ['boolean'],
            'status'                     => ['required', Rule::in(['pending_config', 'active', 'archived'])],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex'       => 'Alamat hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
            'slug.unique'      => 'Alamat ini sudah dipakai jurnal lain.',
            'doi_prefix.regex' => 'Prefix DOI harus berformat 10.xxxx, misalnya 10.12345.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name'          => 'nama jurnal',
            'abbreviation'  => 'singkatan',
            'slug'          => 'alamat jurnal',
            'issn'          => 'p-ISSN',
            'eissn'         => 'e-ISSN',
            'accreditation' => 'akreditasi',
            'publisher'     => 'penerbit',
            'description'   => 'deskripsi',
            'focus_scope'   => 'fokus dan ruang lingkup',
            'contact_email' => 'email kontak',
            'website'       => 'situs web',
            'doi_prefix'    => 'prefix DOI',
            'access_policy' => 'kebijakan akses',
            'review_type'   => 'jenis review',
            'status'        => 'status',
        ];
    }
}