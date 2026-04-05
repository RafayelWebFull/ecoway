<?php

namespace App\Http\Requests\Admin\Order;

use App\Enums\OrderStatusEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetOrdersForCombineRequest extends FormRequest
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
            'ssid_or_name' => ['string'],
            'code' => ['string', 'min:3', 'max:7'],
            'start_date' => ['date_format:Y-m-d'],
            'end_date' => ['date_format:Y-m-d'],
            'status' => ['integer', Rule::in(array_column(OrderStatusEnum::cases(), 'value'))],
            'currency' => ['integer', Rule::in(array_column(TransactionCurrencyTypeEnum::cases(), 'value'))],
            'notify_me' => ['boolean'],
            'is_priority' => ['boolean'],
            'is_valid_for_combine' => ['boolean'],
            'is_choose_all' => ['required', 'boolean'],
            'order_ids' => [
                'array',
                Rule::requiredIf(function () {
                    return ! $this->is_choose_all && empty($this->order_without_ids);
                }),
            ],
            'order_ids.*' => ['integer', Rule::exists('orders', 'id')],
            'order_without_ids' => [
                'array',
                Rule::requiredIf(function () {
                    return ! $this->is_choose_all && empty($this->order_ids);
                }),
            ],
            'order_without_ids.*' => ['integer', Rule::exists('orders', 'id')],
            //TODO WareHouseID
        ];
    }
}
