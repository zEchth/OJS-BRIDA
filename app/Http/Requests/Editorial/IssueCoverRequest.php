<?php

namespace App\Http\Requests\Editorial;

use Illuminate\Foundation\Http\FormRequest;

/** Unggahan sampul edisi, dengan ketentuan berkas yang sama seperti sampul jurnal. */
class IssueCoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageCover', $this->route('issue'));
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['cover' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=300,min_height=400']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cover.required'   => 'Pilih gambar sampul.',
            'cover.image'      => 'Berkas harus berupa gambar.',
            'cover.mimes'      => 'Sampul harus berformat JPG, PNG, atau WEBP.',
            'cover.max'        => 'Ukuran sampul maksimal 5 MB.',
            'cover.dimensions' => 'Ukuran sampul minimal 300 × 400 piksel.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['cover' => 'sampul'];
    }
}
