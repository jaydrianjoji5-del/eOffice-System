<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive()
            && in_array($this->user()->Role, ['Admin', 'Staff'], true);
    }

    public function rules(): array
    {
        return [
            'Title' => ['required', 'string', 'max:255'],
            'Types' => ['required', Rule::in([
                'Internal Memo (Informational)',
                'Internal Memo (Actionable)',
                'External Letter',
            ])],
            'Description' => ['nullable', 'string'],
            'file' => ['nullable', 'file', 'max:10240'],
        ];
    }
}
