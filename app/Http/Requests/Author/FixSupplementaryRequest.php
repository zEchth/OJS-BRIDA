<?php

namespace App\Http\Requests\Author;

/** Perbaikan berkas pendukung pada naskah yang dikembalikan: aturan berkas sama dengan wizard, wewenangnya berbeda. */
class FixSupplementaryRequest extends UploadSupplementaryRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('fixFiles', $this->route('submission'));
    }
}
