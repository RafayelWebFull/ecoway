<?php

namespace App\Http\Requests\Admin\Order;

use App\Rules\AddProductsInOrderValidationRule;
use App\Rules\ValidateProductsArrayIds;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class UpdateOrderRequest extends FormRequest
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
        $orderId = $this->route('id');

        return [
            'deleted_product_ids' => ['array'],
            'deleted_product_ids.*' => ['integer', Rule::exists('product_colors', 'id')],
            'updated_products' => [
                'array',
                new ValidateProductsArrayIds($orderId, 'product_colors')
            ],
            'updated_products.*.id' => ['integer', Rule::exists('product_colors', 'id')],
            'updated_products.*.quantity' => ['integer', 'min:1'],
            'added_products' => [
                'array',
                new AddProductsInOrderValidationRule($orderId),
            ],
            'added_products.*.id' => ['integer', Rule::exists('product_colors', 'id')],
            'added_products.*.quantity' => ['integer', 'min:1'],
            'description' => ['string', 'max:255'],
            'address' => ['string', 'max:255'],
            'local_country_region_id' => ['integer', Rule::exists('shipping_prices', 'local_country_region_id')],
        ];
    }


    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors()->all();

        throw new HttpResponseException(response()->json([
            'errors' => $errors,
        ], ResponseAlias::HTTP_UNPROCESSABLE_ENTITY));
    }
}
