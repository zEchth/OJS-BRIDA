<?php

// JournalRequest.php

namespace App\Http\Requests;

use App\Models\JournalAccreditation;
use App\Support\ArticleOptions;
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
            'accepting_submissions'      => $this->boolean('accepting_submissions'),
            'is_featured'                => $this->boolean('is_featured'),
            // Slug dari input, atau dibuat otomatis dari nama bila dikosongkan
            'slug' => Str::slug((string) ($this->input('slug') ?: $this->input('name'))),
        ]);
    }

    public function rules(): array
    {
        $journal = $this->route('journal');

        return [
            'name'                      => ['required', 'string', 'max:150'],
            'abbreviation'              => ['nullable', 'string', 'max:30'],
            'slug'                      => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('journals', 'slug')->ignore($journal)],
            'issn'                      => ['nullable', 'string', 'max:50'],
            'eissn'                     => ['nullable', 'string', 'max:50'],
            'accreditation_rank'        => ['nullable', Rule::in([1, 2, 3, 4, 5, 6])],
            'accreditation_sk'          => ['nullable', 'required_with:accreditation_rank', 'string', 'max:100'],
            'accreditation_valid_from'  => ['nullable', 'date'],
            'accreditation_valid_until' => ['nullable', 'required_with:accreditation_rank', 'date', 'after_or_equal:accreditation_valid_from'],
            'accreditation_sinta_url'   => ['nullable', 'url:https', 'max:255', function (string $attribute, mixed $value, \Closure $fail) {
                if (! in_array(strtolower((string) parse_url((string) $value, PHP_URL_HOST)), JournalAccreditation::SINTA_HOSTS, true)) {
                    $fail('Tautan harus mengarah ke situs SINTA (sinta.kemdiktisaintek.go.id).');
                }
            }],
            'publisher'                  => ['nullable', 'string', 'max:150'],
            'description'                => ['nullable', 'string', 'max:3000'],
            'focus_scope'                => ['nullable', 'string', 'max:5000'],
            'contact_email'              => ['required', 'email', 'max:100'],
            'website'                    => ['nullable', 'url', 'max:255'],
            'doi_prefix'                 => ['nullable', 'regex:/^10\.\d{4,9}$/'],
            'allow_author_self_register' => ['boolean'],
            'accepting_submissions'      => ['boolean'],
            'license_url'                => ['nullable', Rule::in(array_keys(ArticleOptions::licenses()))],
            'copyright_holder'           => ['sometimes', 'required', Rule::in(array_keys(ArticleOptions::copyrightHolders()))],
            'is_featured'                => ['boolean'],
            'status'                     => ['required', Rule::in(['pending_config', 'active', 'archived'])],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex'                               => 'Alamat hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
            'slug.unique'                              => 'Alamat ini sudah dipakai jurnal lain.',
            'doi_prefix.regex'                         => 'Prefix DOI harus berformat 10.xxxx, misalnya 10.12345.',
            'accreditation_sk.required_with'           => 'Nomor SK wajib diisi bila peringkat dipilih.',
            'accreditation_valid_until.required_with'  => 'Tanggal berakhir wajib diisi bila peringkat dipilih.',
            'accreditation_valid_until.after_or_equal' => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
            'accreditation_sinta_url.url'              => 'Tautan SINTA harus diawali https://.',
            'license_url.in'                           => 'Pilih lisensi dari daftar.',
            'copyright_holder.in'                      => 'Pilih pemegang hak cipta dari daftar.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name'                      => 'nama jurnal',
            'abbreviation'              => 'singkatan',
            'slug'                      => 'alamat jurnal',
            'issn'                      => 'p-ISSN',
            'eissn'                     => 'e-ISSN',
            'accreditation'             => 'akreditasi',
            'publisher'                 => 'penerbit',
            'description'               => 'deskripsi',
            'focus_scope'               => 'fokus dan ruang lingkup',
            'contact_email'             => 'email kontak',
            'website'                   => 'situs web',
            'doi_prefix'                => 'prefix DOI',
            'status'                    => 'status',
            'accreditation_rank'        => 'peringkat akreditasi',
            'accreditation_sk'          => 'nomor SK',
            'accreditation_valid_from'  => 'tanggal mulai',
            'accreditation_valid_until' => 'tanggal berakhir',
            'accreditation_sinta_url'   => 'tautan SINTA',
            'license_url'               => 'lisensi artikel',
            'copyright_holder'          => 'pemegang hak cipta',
        ];
    }

    /**
     * Kolom tabel jurnal saja; isian akreditasi disimpan terpisah oleh JournalAccreditationRecorder.
     *
     * @return array<string, mixed>
     */
    public function journalAttributes(): array
    {
        return collect($this->validated())->reject(fn ($value, string $key) => str_starts_with($key, 'accreditation_'))->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function accreditationAttributes(): array
    {
        return collect($this->validated())->filter(fn ($value, string $key) => str_starts_with($key, 'accreditation_'))->all();
    }
}
