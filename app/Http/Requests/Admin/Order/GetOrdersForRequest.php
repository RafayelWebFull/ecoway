<?php

namespace App\Http\Requests\Admin\Order;

use App\Enums\OrderStatusEnum;
use App\Enums\BranchStockTypeEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Rules\WarehouseIdFilterValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetOrdersForRequest extends FormRequest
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
            'warehouse_id' => [
                'integer',
                new WarehouseIdFilterValidationRule(),
            ],
            'order_number' => ['integer'],
            'ssid_or_name' => ['string'],
            'code' => ['string', 'min:3'],
            'stock_for_branch' => ['integer', Rule::in(array_column(BranchStockTypeEnum::cases(), 'value'))],
            'start_date' => ['date_format:Y-m-d'],
            'end_date' => ['date_format:Y-m-d'],
            'status' => ['integer', Rule::in(array_column(OrderStatusEnum::cases(), 'value'))],
            'currency' => ['integer', Rule::in(array_column(TransactionCurrencyTypeEnum::cases(), 'value'))],
            'notify_me' => ['boolean'],
            'is_priority' => ['boolean'],
            'combined' => ['boolean'],
            'single' => ['boolean'],
            'is_valid_for_combine' => ['boolean'],
            'per_page' => ['integer', 'gte:0'],
            'page' => ['integer', 'gte:0'],
        ];
    }
}
