<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() && $this->user()?->isActive();
    }

    public function rules(): array
    {
        return [
            'Username' => ['required', 'string', 'max:255', 'unique:users,Username'],
            'Email' => ['required', 'email', 'max:255', 'unique:users,Email'],
            'Password' => ['required', 'string', 'min:8', 'confirmed'],
            'Role' => ['required', Rule::in(['Staff', 'Admin'])],
            'Status' => ['required', Rule::in(['Active', 'Inactive'])],
        ];
    }
}
