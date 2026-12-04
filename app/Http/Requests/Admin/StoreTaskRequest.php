<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() && $this->user()?->isActive();
    }

    public function rules(): array
    {
        return [
            'Document_ID' => [
                'required',
                Rule::exists('documents', 'Document_ID')
                    ->where('Status', 'Authorized'),
            ],
            'User_ID' => [
                'required',
                Rule::exists('users', 'User_ID')
                    ->where('Role', 'Staff')
                    ->where('Status', 'Active'),
            ],
            'Task_Description' => ['required', 'string', 'max:10000'],
        ];
    }
}
