<?php

namespace App\Http\Requests\Brand;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateBrandRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'brands' => ['required', 'array'],
            'brands.*.image' => ['required', 'image', 'mimes:jpeg,jpg,bmp,png,webp', 'max:2000'],
            'brands.*.translatable_info.*.name' => [
                'required',
                'max:64',
                'string',
                'distinct',
                Rule::unique('brand_translations', 'name'),
            ],
        ];
    }
}
