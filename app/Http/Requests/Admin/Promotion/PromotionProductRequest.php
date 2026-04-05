<?php

namespace App\Http\Requests\Admin\Promotion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


final class PromotionProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_code_or_name' => [
                'required',
                'min:3',
            ],
            'language_code' => ['required', 'string', Rule::exists('languages', 'locale')],
        ];
    }
}
