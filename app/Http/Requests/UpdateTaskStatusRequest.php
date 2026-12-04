<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $this->user()?->Status === 'Active'
            && $this->user()?->Role === 'Staff'
            && (int) $task?->User_ID === (int) $this->user()->getKey();
    }

    public function rules(): array
    {
        return [
            'Status' => ['required', Rule::in(['In Progress', 'Completed'])],
        ];
    }
}
