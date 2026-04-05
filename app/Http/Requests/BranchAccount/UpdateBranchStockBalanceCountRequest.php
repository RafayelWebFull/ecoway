<?php

namespace App\Http\Requests\BranchAccount;

use App\Enums\StockOrderStatusEnum;
use App\Models\ProductColor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateBranchStockBalanceCountRequest extends FormRequest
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
            'product_id' => ['required', 'integer', Rule::exists(ProductColor::class, 'id')],
            'branch_stock_type_to' => ['required', 'integer', Rule::in(array_map(fn ($enum) => $enum->value, StockOrderStatusEnum::cases()))],
            'count' => ['required', 'integer', 'min:1'],
        ];
    }
}
