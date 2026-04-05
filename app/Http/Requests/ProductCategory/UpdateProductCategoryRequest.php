<?php

namespace App\Http\Requests\ProductCategory;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateProductCategoryRequest extends FormRequest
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
            'is_active' => ['boolean'],
            'is_top' => ['boolean'],
            'translatable_info.*.name' => [
                'max:64',
                'string',
                'distinct',
                Rule::unique('product_category_translations')->ignore($this->category->id, 'product_category_id'),
            ],
        ];
    }
}
