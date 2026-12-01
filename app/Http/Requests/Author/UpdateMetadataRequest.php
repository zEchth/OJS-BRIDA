<?php

namespace App\Http\Requests\Author;

use App\Models\Submission;
use App\Models\SubmissionFile;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Langkah 3 wizard: metadata naskah. Draft boleh disimpan tidak lengkap (hanya judul yang wajib);
 * kelengkapan abstrak dan jumlah kata kunci (3 sampai 8) diperiksa saat kirim.
 */
class UpdateMetadataRequest extends FormRequest
{
    public const MAX_KEYWORDS = 8;

    /** Isian formulir metadata; ikut dibawa saat daftar penulis diubah agar yang belum disimpan tidak hilang. */
    public const FIELDS = ['prefix', 'title', 'subtitle', 'abstract', 'keywords', 'comments_for_editor'];

    /**
     * Otorisasi lebih dulu dari validasi (403). Langkah ini baru terbuka setelah persyaratan disetujui
     * dan naskah utama diunggah, sehingga tidak bisa dilewati dengan mengirim langsung ke endpoint.
     */
    public function authorize(): bool
    {
        /** @var Submission $submission */
        $submission = $this->route('submission');

        return $this->user()->can('update', $submission)
            && $submission->requirements_agreed_at !== null
            && $submission->files()->where('file_type', SubmissionFile::TYPE_MANUSCRIPT)->exists();
    }

    /** Kata kunci dikirim sebagai array tag atau satu isian (dipisah koma, titik koma, atau baris baru), lalu dijadikan array tanpa duplikat. */
    protected function prepareForValidation(): void
    {
        $raw = $this->input('keywords');

        if (is_array($raw)) {
            $raw = implode(',', array_filter($raw, 'is_string'));
        }

        if (! is_string($raw)) {
            return;
        }

        $keywords = collect(preg_split('/[,;\r\n]+/u', $raw))
            ->map(fn (string $keyword) => trim(preg_replace('/\s+/u', ' ', $keyword)))
            ->filter()
            ->unique(fn (string $keyword) => mb_strtolower($keyword))
            ->values()
            ->all();

        $this->merge(['keywords' => $keywords]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'prefix'              => ['nullable', 'string', 'max:50'],
            'title'               => ['required', 'string', 'max:255'],
            'subtitle'            => ['nullable', 'string', 'max:255'],
            'abstract'            => ['nullable', 'string', 'max:3000'],
            'comments_for_editor' => ['nullable', 'string', 'max:5000'],
            'keywords'            => ['nullable', 'array', 'max:'.self::MAX_KEYWORDS],
            'keywords.*'          => ['string', 'max:60'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul naskah wajib diisi.',
            'abstract.max'   => 'Abstrak maksimal 3000 karakter.',
            'keywords.max'   => 'Kata kunci maksimal '.self::MAX_KEYWORDS.' butir.',
            'keywords.*.max' => 'Setiap kata kunci maksimal 60 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title'               => 'judul',
            'subtitle'            => 'subjudul',
            'abstract'            => 'abstrak',
            'comments_for_editor' => 'komentar untuk editor',
            'keywords'            => 'kata kunci',
        ];
    }
}
