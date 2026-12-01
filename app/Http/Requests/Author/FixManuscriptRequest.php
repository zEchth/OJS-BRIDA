<?php

namespace App\Http\Requests\Author;

/** Perbaikan naskah utama pada naskah yang dikembalikan: aturan berkas sama dengan wizard, wewenangnya berbeda. */
class FixManuscriptRequest extends UploadManuscriptRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('fixFiles', $this->route('submission'));
    }
}
