<?php

namespace App\Http\Requests\DeliverAccount;

use App\Enums\DeliveryPaidByEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\PaymentStatus;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Enums\WithdrawRequestTypeEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateDeliveryWithdrawRequestRequest extends FormRequest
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
            'is_select_all' => ['required', 'boolean'],
            'order_ids' => [
                'array',
                Rule::requiredIf(function () {
                    return ! $this->is_select_all && empty($this->order_without_ids);
                }),
            ],
            'order_ids.*' => ['integer', Rule::exists('orders', 'id')],
            'order_without_ids' => [
                'array',
                Rule::requiredIf(function () {
                    return ! $this->is_select_all && empty($this->order_ids);
                }),
            ],
            'type' => ['required', Rule::in(array_column(WithdrawRequestTypeEnum::cases(), 'value'))],
            'comment' => ['nullable', 'string'],
            'order_without_ids.*' => ['integer', Rule::exists('orders', 'id')],
            'order_number' => ['integer'],
            'multiple_order_number' => ['string'],
            'receiver_name_or_ssid' => ['string'],
            'start_date' => ['date_format:Y-m-d'],
            'end_date' => ['date_format:Y-m-d'],
            'order_status' => ['integer', Rule::in(array_column(OrderStatusEnum::cases(), 'value'))],
            'currency' => ['integer', Rule::in(array_column(TransactionCurrencyTypeEnum::cases(), 'value'))],
            'local_country_region_id' => [Rule::exists('local_country_regions', 'id')],
            'payment_status' => ['integer', Rule::in(array_column(PaymentStatus::cases(), 'value'))],
            'delivery_paid_by' => ['integer', Rule::in(array_column(DeliveryPaidByEnum::cases(), 'value'))],
            'is_combined' => ['boolean'],
            'finance_password' => ['nullable', 'string'],
        ];
    }
}
