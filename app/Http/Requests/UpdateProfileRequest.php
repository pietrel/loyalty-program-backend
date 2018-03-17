<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $userId = auth('api')->id();

        return [
            'name' => 'sometimes|required|string|max:191',
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:191',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => 'nullable|string|max:32',
            'password' => 'sometimes|required|string|min:8|confirmed',
        ];
    }
}
