<?php

namespace App\Http\Requests\Order;

use App\Enums\OrderRecipientEnum;
use App\Enums\PaymentMethodEnum;
use App\Enums\WalletTypeEnum;
use App\Rules\CheckWalletAvailabilityValidationRule;
use App\Rules\PaidForOrderRule;
use App\Rules\PaidForShippingRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateOrderRequest extends FormRequest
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
            //Recipient
            'recipient_info' => ['required', 'array'],
            'recipient_info.recipient' => ['required', 'integer', Rule::in(array_column(OrderRecipientEnum::cases(), 'value'))],
            'recipient_info.local_country_id' => ['required', Rule::exists('local_countries', 'id')],
            'recipient_info.local_country_region_id' => ['required', Rule::exists('shipping_prices', 'local_country_region_id')],
            'recipient_info.name' => ['required', 'string', 'max:255'],
            'recipient_info.phone_number' => ['required'],
            'recipient_info.phone_number2' => ['nullable'],
            'recipient_info.street_name' => ['required', 'string', 'max:64'],
            'recipient_info.apartment' => ['required', 'string', 'max:64'],
            'recipient_info.floor' => ['string', 'max:64'],
            'recipient_info.description' => ['string', 'max: 255'],
            'recipient_info.save_address' => [
                'boolean',
                Rule::requiredIf($this->input('recipient_info.recipient') == OrderRecipientEnum::PARTNER->value),
            ],

            //Notification
            'notify_me' => ['boolean'],

            //Payment
            'shipping_payment_method' => ['required', Rule::in(array_column(PaymentMethodEnum::cases(), 'value'))],
            'paid_for_shipping' => [
                'numeric',
                Rule::when(
                    (int) $this->input('shipping_payment_method') === PaymentMethodEnum::E_WALLET->value,
                    [
                        'required',
                        function () {
                            return new CheckWalletAvailabilityValidationRule(WalletTypeEnum::GENERAL->value);
                        },
                        function () {
                            return new PaidForShippingRule($this->input('recipient_info.local_country_region_id'));
                        },
                    ]
                ),
            ],
            'order_payment_method' => ['required', Rule::in(array_column(PaymentMethodEnum::cases(), 'value'))],
            'paid_for_order' => [
                'numeric',
                function () {
                    Rule::when(
                        (int) $this->input('order_payment_method') === PaymentMethodEnum::E_WALLET->value,
                        array_merge(
                            (int) $this->input('order_payment_wallet_type') === WalletTypeEnum::GENERAL->value
                                ? ['required', new PaidForOrderRule()]
                                : [],
                            [new CheckWalletAvailabilityValidationRule($this->input('order_payment_wallet_type'))]
                        )
                    );
                },
            ],
            'order_payment_wallet_type' => [
                Rule::in(array_column(WalletTypeEnum::cases(), 'value')),
                Rule::requiredIf($this->input('order_payment_method') == PaymentMethodEnum::E_WALLET->value),
            ],
            'finance_password' => [
                'string',
                Rule::requiredIf(function () {
                    $orderMethod = (int) $this->input('order_payment_method');
                    $shippingMethod = (int) $this->input('shipping_payment_method');

                    return $orderMethod === PaymentMethodEnum::E_WALLET->value ||
                        $shippingMethod === PaymentMethodEnum::E_WALLET->value;
                }),
            ],
        ];
    }
}
