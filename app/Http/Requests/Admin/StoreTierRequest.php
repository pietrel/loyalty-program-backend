<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreTierRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'required|string|max:191|unique:tiers,name',
            'min_points' => 'required|integer|min:0',
            'multiplier' => 'required|numeric|min:1|max:10',
            'perks' => 'nullable|string',
        ];
    }
}
