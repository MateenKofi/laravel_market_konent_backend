<?php

namespace App\Http\Requests\v1;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id'  => 'nullable|integer|exists:users,id',
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'phone'    => 'nullable|string|max:20',
            'role_id'  => 'nullable|integer|exists:roles,id',
            'image'    => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'status'   => 'nullable|in:active,inactive',
        ];
    }
}
