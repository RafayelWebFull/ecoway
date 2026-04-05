<?php

namespace App\Http\Requests\CombinedOrder;

use App\Enums\OrderStatusEnum;
use App\Rules\ChangeCombineOrderValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ChangeCombinedOrderStatusRequest extends FormRequest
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
            'changeable_status' => [
                'required',
                Rule::in(array_map(fn ($enum) => $enum->value, OrderStatusEnum::cases())),
            ],
            'is_select_all' => ['required', 'boolean'],
            'combined_order_ids' => [
                'array',
                Rule::requiredIf(function () {
                    return ! $this->is_select_all && empty($this->combined_order_without_ids);
                }),
            ],
            'combined_order_ids.*' => ['integer', Rule::exists('combined_orders', 'id')],
            'combined_order_without_ids' => [
                'array',
                Rule::requiredIf(function () {
                    return ! $this->is_select_all && empty($this->combined_order_ids);
                }),
            ],
            'delivery_id' => [Rule::exists('users', 'id')],
            'combined_order_without_ids.*' => ['integer', Rule::exists('combined_orders', 'id')],
            'order_number' => ['integer'],
            'combined_order_number' => ['integer'],
            'ssid_or_name' => ['string'],
            'start_date' => ['date_format:Y-m-d'],
            'end_date' => ['date_format:Y-m-d'],
            'status' => ['integer', Rule::in(array_column(OrderStatusEnum::cases(), 'value'))],
            'local_country_id' => ['integer', Rule::exists('local_countries', 'id')],
            'local_country_region_id' => ['integer', Rule::exists('local_country_regions', 'id')],
        ];
    }
}
