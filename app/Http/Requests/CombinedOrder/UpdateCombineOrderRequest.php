<?php

namespace App\Http\Requests\CombinedOrder;

use App\Rules\DecimalCurrencyValueRule;
use App\Rules\UpdateCombineOrderValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class UpdateCombineOrderRequest extends FormRequest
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
        $combineOrderId = $this->route('combined_order');

        return [
            'order_numbers' => ['array', 'min:2'],
            'order_numbers.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('orders', 'id'),
                new UpdateCombineOrderValidationRule($combineOrderId),
            ],
            'user_id' => [Rule::exists('users', 'id')],
            'local_country_id' => [Rule::exists('local_countries', 'id')],
            'local_country_region_id' => [Rule::exists('local_country_regions', 'id')],
            'shipping_amount' => [new DecimalCurrencyValueRule()],
            'receiver_name' => ['string', 'max:255'],
            'phone_number' => ['nullable'],
            'address' => ['string', 'max:255'],
            'info' => ['string'],
            'is_paid_by_receiver_wallet' => [
                'boolean',
            ],
        ];
    }

    /**
     * Handle a failed validation attempt.
     */
    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors()->all();

        throw new HttpResponseException(response()->json([
            'errors' => $errors,
        ], ResponseAlias::HTTP_UNPROCESSABLE_ENTITY));
    }

}
