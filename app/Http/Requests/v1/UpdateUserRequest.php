<?php

namespace App\Http\Requests\v1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules(): array
    {
        $method = $this->method();

        $rules = [
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'name' => ['string', 'max:255'],
            'email' => [
                'email',
                Rule::unique('users', 'email')->ignore($this->route('user'), 'id'),
            ],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'status' => ['nullable', 'in:active,inactive'],
        ];

        // If PUT → all fields required (except nullable ones)
        if ($method === 'PUT') {
            $putRules = $rules;
            $putRules['name'] = ['required', 'string', 'max:255'];
            $putRules['email'] = ['required', 'email', Rule::unique('users', 'email')->ignore($this->route('user'), 'id')];
            return $putRules;
        }

        // If PATCH → only provided fields required
        return array_map(fn($rule) => array_merge(['sometimes'], (array) $rule), $rules);
    }
}
