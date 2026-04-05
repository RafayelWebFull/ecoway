<?php

namespace App\Http\Requests\BranchAccount;

use App\Enums\BranchStockTypeEnum;
use App\Enums\OrderRecipientEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Rules\ValidateBranchWalletForOrderRule;
use App\Rules\ValidateProductColorQuantityForBranchOrder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

final class CreateBranchOrderRequest extends FormRequest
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
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'currency_type' => ['required', 'integer', Rule::in(array_column(TransactionCurrencyTypeEnum::cases(), 'value'))],
            'product_colors' => [
                'required',
                'array',
                'min:1',
                new ValidateBranchWalletForOrderRule(
                    $this->input('currency_type'),
                    $this->input('user_id')
                ),
            ],
            'product_colors.*.id' => ['required', 'integer', 'min:1', Rule::exists('product_colors', 'id')],
            'product_colors.*.quantity' => [
                'required',
                'integer',
                'gt:0',
                function ($attribute, $value, $fail) {
                    $index = explode('.', $attribute)[1];
                    $productColorId = request()->input("product_colors.$index.id");
                    $rule = new ValidateProductColorQuantityForBranchOrder(
                        $productColorId, auth()->id(),
                        $this->input('branch_stock_type'),
                        $this->input('currency_type'),
                    );
                    $rule->validate($attribute, $value, $fail);
                },
            ],
            'shipping_fee' => ['nullable'],
            'description' => ['nullable', 'string'],
            'recipient_type' => ['required', 'integer', Rule::in(array_column(OrderRecipientEnum::cases(), 'value'))],
            'recipient_name' => [
                Rule::requiredIf($this->input('recipient_type') === OrderRecipientEnum::CLIENT->value),
                'string',
                'max:255',
            ],
            'recipient_address' => [
                Rule::requiredIf($this->input('recipient_type') === OrderRecipientEnum::CLIENT->value),
                'string',
                'max:255',
            ],
            'recipient_phone_number' => [
                Rule::requiredIf($this->input('recipient_type') === OrderRecipientEnum::CLIENT->value),
            ],
            'recipient_info_phone_number2' => ['nullable'],
            'pin_code' => [
                Rule::requiredIf((int) $this->input('currency_type') === TransactionCurrencyTypeEnum::GFT->value),
                Rule::exists('wallets', 'pin_code'),
            ],
            'branch_stock_type' => ['required', Rule::in(array_map(fn ($enum) => $enum->value, BranchStockTypeEnum::cases()))],
        ];
    }

    /**
     * Custom messages for validation errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'The user ID is required.',
            'user_id.integer' => 'The user ID must be an integer.',
            'user_id.exists' => 'The selected user ID does not exist.',

            'currency_type.required' => 'The currency type is required.',
            'currency_type.integer' => 'The currency type must be an integer.',
            'currency_type.in' => 'The selected currency type is invalid.',

            'product_colors.required' => 'At least one product color is required.',
            'product_colors.array' => 'The product colors must be an array.',
            'product_colors.min' => 'At least one product color is required.',

            'product_colors.*.id.required' => 'Each product color must have an ID.',
            'product_colors.*.id.integer' => 'The product color ID must be an integer.',
            'product_colors.*.id.exists' => 'One or more selected product colors do not exist.',

            'product_colors.*.quantity.required' => 'Each product color must have a quantity.',
            'product_colors.*.quantity.integer' => 'The quantity must be an integer.',
            'product_colors.*.quantity.gt' => 'The quantity must be greater than zero.',

            'shipping_fee.required' => 'The shipping fee is required.',

            'description.string' => 'The description must be a string.',

            'recipient_type.required' => 'The recipient type is required.',
            'recipient_type.integer' => 'The recipient type must be an integer.',
            'recipient_type.in' => 'The selected recipient type is invalid.',

            'recipient_name.required' => 'The recipient name is required when the recipient type is CLIENT.',
            'recipient_name.string' => 'The recipient name must be a string.',
            'recipient_name.max' => 'The recipient name may not be greater than 255 characters.',

            'recipient_address.required' => 'The recipient address is required when the recipient type is CLIENT.',
            'recipient_address.string' => 'The recipient address must be a string.',
            'recipient_address.max' => 'The recipient address may not be greater than 255 characters.',

            'recipient_phone_number.required' => 'The recipient phone number is required when the recipient type is CLIENT.',

            'pin_code.required' => 'The pin code is required when the currency type is GFT.',
            'pin_code.exists' => 'The entered pin code is invalid.',

            'branch_stock_type.required' => 'The branch stock type is required.',
            'branch_stock_type.in' => 'The selected branch stock type is invalid.',
        ];
    }

    /**
     * Handle a failed validation attempt.
     */
    protected function failedValidation(Validator $validator): void
    {
        $errors = [];

        foreach ($validator->errors()->messages() as $field => $messageArray) {
            foreach ($messageArray as $message) {
                if (preg_match('/product_colors\.(\d+)\.id/', $field, $matches)) {
                    $index = (int) $matches[1] + 1;
                    $colorLabel = $this->getOrdinal($index);
                    $errors[] = str_replace(':color', $colorLabel, $message);
                } else {
                    $errors[] = $message;
                }
            }
        }

        throw new HttpResponseException(response()->json([
            'errors' => $errors,
        ], 422));
    }

    /**
     * Helper method to get the ordinal number (FIRST, SECOND, THIRD, etc.)
     */
    private function getOrdinal($number): string
    {
        return $number.'TH';
    }
}
