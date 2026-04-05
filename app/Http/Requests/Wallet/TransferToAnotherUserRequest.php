<?php

namespace App\Http\Requests\Wallet;

use App\Rules\DecimalCurrencyValueRule;
use App\Rules\TransferToAnotherUserAmountRule;
use App\Rules\TransferToAnotherUserReceiverSsidValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class TransferToAnotherUserRequest extends FormRequest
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
            'receiver_ssid' => [
                'required',
                Rule::exists('users', 'ssid'),
                new TransferToAnotherUserReceiverSsidValidationRule(),
            ],
            'description' => ['required', 'string', 'max:255'],
            'amount' => [
                'required',
                new DecimalCurrencyValueRule(),
                new TransferToAnotherUserAmountRule(),
            ],
            'save_receiver' => ['boolean'],
        ];
    }
}
