<?php

namespace App\Http\Requests\Admin\StockOrder;

use App\Rules\StockOrderStatusValidationRule;
use App\Rules\UserRoleValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateStockOrderRequest extends FormRequest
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
        $stockOrderId = $this->route('stock_order');

        return [
            'is_for_store' => ['boolean'],
            'user_id' => [
                'integer',
                Rule::exists('users', 'id'),
                new UserRoleValidationRule(),
            ],
            'stocks' => ['array', 'min:1', new StockOrderStatusValidationRule($stockOrderId)],
            'stocks.*.stock_id' => ['integer'],
            'stocks.*.count' => ['integer', 'min:1'],
            'deleted_stocks' => ['array'],
            'deleted_stocks.*' => ['integer', Rule::exists('stocks', 'id')],
        ];
    }
}
