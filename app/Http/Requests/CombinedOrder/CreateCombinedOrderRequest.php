<?php

namespace App\Http\Requests\CombinedOrder;

use App\Enums\WalletTypeEnum;
use App\Rules\CheckAmountAvailabilityValidationRule;
use App\Rules\CombineOrderValidationRule;
use App\Rules\DecimalCurrencyValueRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class CreateCombinedOrderRequest extends FormRequest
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
            'order_numbers' => ['required', 'array', 'min:2'],
            'order_numbers.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('orders', 'id'),
                new CombineOrderValidationRule(),
            ],
            'user_id' => [
                Rule::requiredIf(function () {
                    return ! $this->is_paid_by_receiver_wallet;
                }),
                Rule::exists('users', 'id')
            ],
            'local_country_id' => ['required', Rule::exists('local_countries', 'id')],
            'local_country_region_id' => ['required', Rule::exists('local_country_regions', 'id')],
            'shipping_amount' => ['required', new DecimalCurrencyValueRule()],
            'receiver_name' => ['string', 'max:255'],
            'phone_number' => ['required'],
            'address' => ['required', 'string', 'max:255'],
            'info' => ['string'],
            'is_paid_by_receiver_wallet' => [
                'boolean',
                new CheckAmountAvailabilityValidationRule($this->user_id, WalletTypeEnum::GENERAL->value),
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
