<?php

namespace App\Http\Requests\Admin\Order;

use App\Enums\OrderStatusEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Rules\WarehouseIdFilterValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetProductPricedCountRequest extends FormRequest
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
            'code' => ['required'],
            'warehouse_id' => [
                'integer',
                new WarehouseIdFilterValidationRule(),
            ],
            'order_number' => ['integer'],
            'ssid_or_name' => ['string'],
            'start_date' => ['date_format:Y-m-d'],
            'end_date' => ['date_format:Y-m-d'],
            'status' => ['integer', Rule::in(array_column(OrderStatusEnum::cases(), 'value'))],
            'currency' => ['integer', Rule::in(array_column(TransactionCurrencyTypeEnum::cases(), 'value'))],
            'notify_me' => ['boolean'],
            'is_priority' => ['boolean'],
            'combined' => ['boolean'],
            'is_valid_for_combine' => ['boolean'],
        ];
    }
}
