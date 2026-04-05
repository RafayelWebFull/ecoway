<?php

namespace App\Http\Requests\ShippingPrice;

use App\Rules\DecimalCurrencyValueRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateShippingPriceRequest extends FormRequest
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
     * amount_from and amount_to should be a number with up to 14 digits before the decimal
     * and up to 2 digits after the decimal. The number must be greater than 0.
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'local_country_region_id' => [
                Rule::exists('local_country_regions', 'id'),
                Rule::unique('shipping_prices', 'local_country_region_id')
                    ->ignore($this->local_country_region_id, 'local_country_region_id'),
            ],
            'price' => [new DecimalCurrencyValueRule()],
            'is_active' => ['boolean'],
        ];
    }
}
