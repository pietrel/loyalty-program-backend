<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitReceiptRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'spend_amount' => 'required|numeric|min:0.01|max:100000',
            'reference_id' => 'required|string|max:128',
            'description' => 'nullable|string|max:191',
        ];
    }
}
