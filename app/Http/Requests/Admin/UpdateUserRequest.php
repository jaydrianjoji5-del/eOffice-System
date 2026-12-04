<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() && $this->user()?->isActive();
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'Username' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'Username')->ignore($user->getKey(), 'User_ID'),
            ],
            'Email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'Email')->ignore($user->getKey(), 'User_ID'),
            ],
            'Password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'Role' => ['required', Rule::in(['Staff', 'Admin'])],
            'Status' => ['required', Rule::in(['Active', 'Inactive'])],
        ];
    }
}
