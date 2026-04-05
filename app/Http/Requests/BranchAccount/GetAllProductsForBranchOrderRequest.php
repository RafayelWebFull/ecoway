<?php

namespace App\Http\Requests\BranchAccount;

use App\Enums\BranchStockTypeEnum;
use App\Models\Brand;
use App\Models\ProductCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetAllProductsForBranchOrderRequest extends FormRequest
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
            'category' => ['array'],
            'category.*' => [Rule::exists('product_categories', 'id')],
            'brand' => ['array'],
            'brand.*' => [Rule::exists('brands', 'id')],
            'product_name_or_code' => ['min:2'],
            'language_code' => ['required', 'string', Rule::exists('languages', 'locale')],
            'branch_stock_type' => ['required', Rule::in(array_map(fn ($enum) => $enum->value, BranchStockTypeEnum::cases()))],
            'page' => ['integer'],
            'per_page' => ['integer'],
        ];
    }
}
