<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTierRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $tier = $this->route('tier');
        $tierId = is_object($tier) ? $tier->id : $tier;

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:191',
                Rule::unique('tiers', 'name')->ignore($tierId),
            ],
            'min_points' => 'sometimes|required|integer|min:0',
            'multiplier' => 'sometimes|required|numeric|min:1|max:10',
            'perks' => 'nullable|string',
        ];
    }
}
