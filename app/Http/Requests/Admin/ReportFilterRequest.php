<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->Role === 'Admin' && $this->user()?->Status === 'Active';
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'Types' => ['nullable', Rule::in([
                'Internal Memo (Informational)',
                'Internal Memo (Actionable)',
                'External Letter',
            ])],
            'Status' => ['nullable', Rule::in(['Draft', 'Pending', 'Approved', 'Authorized', 'Rejected'])],
            'Task_Status' => ['nullable', Rule::in(['Assigned', 'In Progress', 'Completed', 'Verified'])],
        ];
    }
}
