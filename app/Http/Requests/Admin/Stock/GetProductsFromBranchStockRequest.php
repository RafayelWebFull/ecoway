<?php

namespace App\Http\Requests\Admin\Stock;

use App\Rules\BranchStockUserRoleValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetProductsFromBranchStockRequest extends FormRequest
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
            'language_code' => ['required', 'string', Rule::exists('languages', 'locale')],
            'brand_id' => ['integer', Rule::exists('brands', 'id')],
            'product_color_code' => ['string', 'min:3'],
            'product_color_name' => ['string', 'min:3'],
            'branch_id' => [
                'integer',
                new BranchStockUserRoleValidationRule(),
            ],
            'per_page' => ['integer'],
            'page' => ['integer'],
        ];
    }
}
