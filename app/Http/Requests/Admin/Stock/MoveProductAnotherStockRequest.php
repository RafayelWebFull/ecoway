<?php

namespace App\Http\Requests\Admin\Stock;

use App\Enums\StockTypeEnum;
use App\Rules\MoveProductToAnotherStockCountValidationRule;
use App\Rules\UserRoleValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class MoveProductAnotherStockRequest extends FormRequest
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
            'product_color_id' => ['required', 'integer', Rule::exists('product_colors', 'id')],
            'user_id' => [
                Rule::requiredIf(function () {
                    return (int) $this->type_to === StockTypeEnum::BRANCH->value;
                }),
                'integer',
                Rule::exists('users', 'id'),
                new UserRoleValidationRule(),
            ],
            'type_from' => [
                Rule::requiredIf(function () {
                    return (int) $this->type_to !== StockTypeEnum::GENERAL->value;
                }),
                Rule::in(array_map(fn ($enum) => $enum->value, StockTypeEnum::cases())),
            ],
            'type_to' => ['required', Rule::in(array_map(fn ($enum) => $enum->value, StockTypeEnum::cases()))],
            'count' => [
                'required',
                'integer',
                'min:1',
                new MoveProductToAnotherStockCountValidationRule(
                    $this->input('type_from'),
                    $this->input('product_color_id'),
                ),
            ],
        ];
    }
}
