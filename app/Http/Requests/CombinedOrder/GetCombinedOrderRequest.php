<?php

namespace App\Http\Requests\CombinedOrder;

use App\Enums\OrderStatusEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetCombinedOrderRequest extends FormRequest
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
            'combined_order_number' => ['integer'],
            'ssid_or_name' => ['string'],
            'start_date' => ['date_format:Y-m-d'],
            'end_date' => ['date_format:Y-m-d'],
            'status' => ['integer', Rule::in(array_column(OrderStatusEnum::cases(), 'value'))],
            'local_country_id' => ['integer', Rule::exists('local_countries', 'id')],
            'local_country_region_id' => ['integer', Rule::exists('local_country_regions', 'id')],
            'per_page' => ['integer'],
            'page' => ['integer'],
        ];
    }
}
