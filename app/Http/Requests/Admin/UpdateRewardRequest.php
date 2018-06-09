<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRewardRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'title' => 'sometimes|required|string|max:191',
            'description' => 'nullable|string',
            'points_cost' => 'sometimes|required|integer|min:1',
            'stock_quantity' => 'sometimes|required|integer|min:0',
            'valid_until' => 'nullable|date',
            'is_active' => 'sometimes|boolean',
        ];
    }
}
