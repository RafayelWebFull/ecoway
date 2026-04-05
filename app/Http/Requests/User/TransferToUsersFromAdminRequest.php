<?php

namespace App\Http\Requests\User;

use App\Enums\UserActivityEnum;
use App\Enums\WalletTypeEnum;
use App\Rules\DecimalCurrencyValueRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class TransferToUsersFromAdminRequest extends FormRequest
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
            'is_select_all' => ['required', 'boolean'],
            'receiver_ids' => [
                'array',
                Rule::requiredIf(function () {
                    return ! $this->is_select_all && empty($this->receiver_without_ids);
                }),
            ],
            'receiver_ids.*' => ['integer', Rule::exists('users', 'id')],
            'receiver_without_ids' => [
                'array',
                Rule::requiredIf(function () {
                    return ! $this->is_select_all && empty($this->receiver_ids);
                }),
            ],
            'receiver_without_ids.*' => ['integer', Rule::exists('users', 'id')],
            'amount' => [
                'required',
                new DecimalCurrencyValueRule(),
            ],
            'description' => ['required'],
            'pv_from' => ['integer', 'gte:0'],
            'pv_to' => ['integer', 'gte:0'],
            'pgv_from' => ['integer', 'gte:0'],
            'pgv_to' => ['integer', 'gte:0'],
            'tgv_from' => ['integer', 'gte:0'],
            'tgv_to' => ['integer', 'gte:0'],
            'activity' => ['integer', Rule::in(array_column(UserActivityEnum::cases(), 'value'))],
            'per_page' => ['integer', 'gte:0'],
            'page' => ['integer', 'gte:0'],
        ];
    }
}
