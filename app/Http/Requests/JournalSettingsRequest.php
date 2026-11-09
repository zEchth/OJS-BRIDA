<?php

namespace App\Http\Requests;

use Illuminate\Support\Arr;

class JournalSettingsRequest extends JournalRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'allow_author_self_register' => $this->boolean('allow_author_self_register'),
            'accepting_submissions'      => $this->boolean('accepting_submissions'),
        ]);
    }

    public function rules(): array
    {
        return Arr::except(parent::rules(), ['slug', 'status', 'is_featured']) + [
            'accepting_submissions' => ['boolean'],
        ];
    }
}