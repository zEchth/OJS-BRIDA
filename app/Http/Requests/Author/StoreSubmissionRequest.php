<?php

namespace App\Http\Requests\Author;

use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Submission;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/** Langkah 0 wizard: memilih jurnal, seksi, dan jenis naskah untuk membuat draft. */
class StoreSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Jurnal harus aktif dan pengguna harus Author aktif di sana; seksi dan jenis naskah
     * harus aktif dan milik jurnal yang dipilih.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $journalId = $this->integer('journal_id');

        return [
            'journal_id' => [
                'required',
                Rule::exists('journals', 'id')->where(
                    fn ($query) => $query->whereIn('id', Journal::openToAuthor($this->user())->select('journals.id'))
                ),
            ],
            'section_id'         => ['required', $this->ownedActive('sections', $journalId)],
            'manuscript_type_id' => ['required', $this->ownedActive('manuscript_types', $journalId)],
        ];
    }

    /**
     * Author hanya boleh punya sejumlah draft terbuka sekaligus (config drafts.max_open_per_user), agar satu akun
     * tidak menimbun draft dan berkas di penyimpanan bersama (temuan audit F06).
     *
     * @return array<callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $limit = (int) config('drafts.max_open_per_user');
            $open  = Submission::where('author_id', $this->user()->id)->where('status', SubmissionStatus::Draft->value)->count();

            if ($open >= $limit) {
                $validator->errors()->add('journal_id', "Anda sudah punya {$limit} draft yang belum dikirim. Selesaikan atau hapus salah satunya sebelum membuat draft baru.");
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'journal_id.exists'         => 'Jurnal ini tidak tersedia. Pastikan jurnal aktif dan Anda terdaftar sebagai Author di sana.',
            'section_id.exists'         => 'Seksi yang dipilih tidak tersedia di jurnal ini.',
            'manuscript_type_id.exists' => 'Jenis naskah yang dipilih tidak tersedia di jurnal ini.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['journal_id' => 'jurnal', 'section_id' => 'seksi', 'manuscript_type_id' => 'jenis naskah'];
    }

    protected function ownedActive(string $table, int $journalId): Exists
    {
        return Rule::exists($table, 'id')->where('journal_id', $journalId)->where('is_active', true);
    }
}
