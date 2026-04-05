<?php

namespace App\Http\Requests\Brand;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateBrandRequest extends FormRequest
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
            'image' => ['image', 'mimes:jpeg,jpg,bmp,png,webp', 'max:2000'],
            'priority_status' => [
                'min:1',
                Rule::unique('brands', 'priority_status')->ignore($this->brand->id, 'id'),
            ],
            'is_active' => ['boolean'],
            'translatable_info.*.name' => [
                'max:64',
                'string',
                'distinct',
                Rule::unique('brand_translations', 'name')->ignore($this->brand->id, 'brand_id'),
            ],
        ];
    }
}
