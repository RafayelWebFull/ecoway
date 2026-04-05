<?php

namespace App\Http\Requests\Admin\Product;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ArchiveProductColorRequest extends FormRequest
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
            'is_select_all' => ['required', 'boolean'],
            'product_color_ids' => [
                'array',
                Rule::requiredIf(function () {
                    return ! $this->is_select_all && empty($this->product_color_without_ids);
                }),
            ],
            'product_color_ids.*' => ['integer', Rule::exists('product_colors', 'id')],
            'product_color_without_ids' => [
                'array',
                Rule::requiredIf(function () {
                    return ! $this->is_select_all && empty($this->product_color_ids);
                }),
            ],
            'product_color_without_ids.*' => ['integer', Rule::exists('product_colors', 'id')],
            'brand_id' => [Rule::exists('brands', 'id')],
            'code' => ['min: 3'],
            'is_available' => ['boolean'],
            'is_new' => ['boolean'],
            'is_new_color' => ['boolean'],
            'is_restocked' => ['boolean'],
            'is_bestseller' => ['boolean'],
            'is_out_of_stock' => ['boolean'],
        ];
    }
}
