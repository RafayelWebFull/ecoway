<?php

namespace App\Http\Requests\Order;

use App\Enums\OrderStatusEnum;
use App\Rules\DecimalCurrencyValueRule;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Rules\WarehouseIdFilterValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetOrdersForPartnerRequest extends FormRequest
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
            'order_number' => ['integer'],
            'warehouse_id' => [
                'integer',
                new WarehouseIdFilterValidationRule(),
            ],
            'start_date' => ['date_format:Y-m-d'],
            'end_date' => ['date_format:Y-m-d'],
            'status' => ['integer', Rule::in(array_column(OrderStatusEnum::cases(), 'value'))],
            'currency' => ['integer', Rule::in(array_column(TransactionCurrencyTypeEnum::cases(), 'value'))],
            'amount_from' => [new DecimalCurrencyValueRule()],
            'amount_to' => [new DecimalCurrencyValueRule()],
            'per_page' => ['integer', 'gte:0'],
            'page' => ['integer', 'gte:0'],
        ];
    }
}
