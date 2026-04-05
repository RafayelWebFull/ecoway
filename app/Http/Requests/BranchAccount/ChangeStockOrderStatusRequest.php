<?php

namespace App\Http\Requests\BranchAccount;

use App\Enums\StockOrderStatusEnum;
use App\Models\StockOrder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ChangeStockOrderStatusRequest extends FormRequest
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
            'stock_order_id' => ['required', 'integer', Rule::exists(StockOrder::class, 'id')],
            'status' => ['required', Rule::in([StockOrderStatusEnum::COMPLETED->value, StockOrderStatusEnum::RETURNED->value])],
        ];
    }
}
