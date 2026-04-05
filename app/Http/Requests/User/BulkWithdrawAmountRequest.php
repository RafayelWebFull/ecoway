<?php

namespace App\Http\Requests\User;

use App\Enums\WalletTypeEnum;
use App\Rules\DecimalCurrencyValueRule;
use App\Rules\MaxPercentAmountValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkWithdrawAmountRequest extends FormRequest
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
            'wallet_type' => ['required', Rule::in(array_column(WalletTypeEnum::cases(), 'value'))],
            'amount_from' => [new DecimalCurrencyValueRule()],
            'amount_to' => [new DecimalCurrencyValueRule()],
            'is_select_all' => ['required', 'boolean'],
            'withdrawal_ids' => [
                'array',
                Rule::requiredIf(function () {
                    return ! $this->is_select_all && empty($this->withdrawal_without_ids);
                }),
            ],
            'withdrawal_ids.*' => ['integer', Rule::exists('users', 'id')],
            'withdrawal_without_ids' => [
                'array',
                Rule::requiredIf(function () {
                    return ! $this->is_select_all && empty($this->withdrawal_ids);
                }),
            ],
            'withdrawal_without_ids.*' => ['integer', Rule::exists('users', 'id')],
            'is_percent' => ['required', 'boolean'],
            'withdrawal_amount' => [
                'required',
                'min:0',
                new MaxPercentAmountValidationRule($this->input('is_percent')),
            ],
            'description' => ['required'],
        ];
    }
}
