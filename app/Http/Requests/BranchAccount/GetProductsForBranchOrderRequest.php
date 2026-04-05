<?php

namespace App\Http\Requests\BranchAccount;

use App\Enums\BranchStockTypeEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetProductsForBranchOrderRequest extends FormRequest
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
            'branch_stock_type' => [Rule::in(array_map(fn ($enum) => $enum->value, BranchStockTypeEnum::cases()))],
            'language_code' => ['required', 'string', Rule::exists('languages', 'locale')],
            'product_code_or_name' => ['required', 'min:3'],
            'user_id' => ['required', Rule::exists('users', 'id')],
        ];
    }
}
