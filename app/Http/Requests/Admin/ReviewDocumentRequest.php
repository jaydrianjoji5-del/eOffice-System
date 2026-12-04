<?php

namespace App\Http\Requests\Admin;

use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = $this->route('document');

        return $document instanceof Document && $this->user()?->isActive() && $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        $document = $this->route('document');
        return [
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'Revision_Notes' => [
                Rule::requiredIf($this->input('decision') === 'reject'),
                'nullable',
                'string',
                'max:10000',
            ],
        ];
    }
}
