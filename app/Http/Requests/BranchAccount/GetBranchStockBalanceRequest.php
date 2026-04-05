<?php

namespace App\Http\Requests\BranchAccount;

use App\Models\Brand;
use App\Models\ProductColor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetBranchStockBalanceRequest extends FormRequest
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
            'brand_id' => [Rule::exists(Brand::class, 'id')],
            'product_code' => ['min:2'],
            'product_name' => ['min:2'],
            'language_code' => ['required', 'string', Rule::exists('languages', 'locale')],
            'page' => ['integer'],
            'per_page' => ['integer'],
        ];
    }
}
