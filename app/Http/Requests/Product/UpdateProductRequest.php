<?php

namespace App\Http\Requests\Product;

use App\Rules\DecimalCurrencyValueRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

final class UpdateProductRequest extends FormRequest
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
            //Translatable Info
            'translatable_info.*.name' => [
                'max:64',
                'distinct',
                Rule::unique('product_translations')->ignore($this->route('product'), 'product_id'),
            ],
            'translatable_info.*.section_description_1' => ['string'],
            'translatable_info.*.section_title_2' => ['string', 'max:64'],
            'translatable_info.*.section_description_2' => ['string'],
            'translatable_info.*.section_title_3' => ['string', 'max:64'],
            'translatable_info.*.section_description_3' => ['string'],
            'translatable_info.*.section_title_4' => ['string', 'max:64'],
            'translatable_info.*.section_description_4' => ['string'],
            'color_info.*.translatable_info.*.color_name' => ['string', 'max:64'],

            //Basic Info
            'basic_info.code' => [
                'string',
                'min:1',
                'max:8',
                Rule::unique('products', 'code')->ignore($this->route('product'), 'id'),
            ],
            'basic_info.price_cu' => [new DecimalCurrencyValueRule()],
            'basic_info.price_gft' => [new DecimalCurrencyValueRule()],
            'basic_info.point' => ['numeric', 'min:0'],
            'basic_info.is_available' => ['boolean'],
            'basic_info.brand_id' => [
                Rule::exists('brands', 'id'),
            ],
            'basic_info.related_products' => [
                'array',
                Rule::exists('product_colors', 'id'),
            ],
            'basic_info.product_category_ids' => [
                'array',
                'min:1',
            ],
            'basic_info.product_category_ids.*' => [
                'integer',
                Rule::exists('product_categories', 'id'),
            ],

            //Product Colors
            'color_info.*.id' => ['integer', Rule::exists('product_colors', 'id')],
            'color_info.*.color_code' => ['max:8'],
            'color_info.*.code' => [
                'string',
                'min:1',
                'max:8',
                Rule::unique('product_colors', 'code')->ignore($this->route('product'), 'product_id'),
            ],
            'color_info.*.available_quantity' => ['numeric'],
            'color_info.*.available_gft' => ['numeric'],
            'color_info.*.is_priority_color' => ['boolean'],
            'color_info.*.is_available' => ['boolean'],
            'color_info.*.is_new' => ['boolean'],
            'color_info.*.is_new_color' => ['boolean'],
            'color_info.*.is_restocked' => ['boolean'],
            'color_info.*.is_bestseller' => ['boolean'],
            'color_info.*.images' => ['array', 'min:1'],
            'deleted_files' => ['array'],
            'deleted_files.*' => [Rule::exists('files', 'id')],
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
            // Translatable Info
            'translatable_info.*.name.required' => 'The product :lang name is required.',
            'translatable_info.*.name.max' => 'The product :lang name may not be greater than 64 characters.',
            'translatable_info.*.name.distinct' => 'The product :lang names must be unique.',
            'translatable_info.*.name.unique' => 'The product :lang name has already been taken.',

            // Basic Info
            'basic_info.code.required' => 'The product code is required.',
            'basic_info.code.min' => 'The product code must be at least 1 character.',
            'basic_info.code.max' => 'The product code may not be greater than 8 characters.',
            'basic_info.code.unique' => 'The product code has already been taken.',
            'basic_info.price_cu.required' => 'The CU price is required.',
            'basic_info.price_cu.numeric' => 'The CU price must be a number.',
            'basic_info.price_cu.regex' => 'The CU price format is invalid.',
            'basic_info.price_gft.required' => 'The GFT price is required.',
            'basic_info.price_gft.numeric' => 'The GFT price must be a number.',
            'basic_info.price_gft.regex' => 'The GFT price format is invalid.',
            'basic_info.point.required' => 'The points are required.',
            'basic_info.point.numeric' => 'The points must be a number.',
            'basic_info.is_available.boolean' => 'The availability status must be true or false.',
            'basic_info.brand_id.required' => 'The brand is required.',
            'basic_info.brand_id.exists' => 'The selected brand does not exist.',
            'basic_info.related_products.array' => 'The related products must be an array.',
            'basic_info.related_products.exists' => 'One or more of the selected related products do not exist.',
            'basic_info.product_category_ids.required' => 'At least one product category is required.',
            'basic_info.product_category_ids.array' => 'The product categories must be an array.',
            'basic_info.product_category_ids.*.exists' => 'One or more of the selected product categories do not exist.',

            // Product Colors
            'color_info.*.color_code.required' => 'The :color color code is required.',
            'color_info.*.color_code.max' => 'The :color color code may not be greater than 8 characters.',
            'color_info.*.code.required' => 'The product :color color code is required.',
            'color_info.*.code.max' => 'The product :color color code may not be greater than 8 characters.',
            'color_info.*.code.unique' => 'The product :color color code has already been taken.',
            'color_info.*.available_quantity.numeric' => 'The :color available quantity must be a number.',
            'color_info.*.available_gft.numeric' => 'The :color available GFT quantity must be a number.',
            'color_info.*.is_priority_color.boolean' => 'The :color priority color status must be true or false.',
            'color_info.*.is_available.boolean' => 'The :color availability status must be true or false.',
            'color_info.*.is_new.boolean' => 'The :color new status must be true or false.',
            'color_info.*.is_new_color.boolean' => 'The :color new color status must be true or false.',
            'color_info.*.is_restocked.boolean' => 'The :color restocked status must be true or false.',
            'color_info.*.is_bestseller.boolean' => 'The :color bestseller status must be true or false.',
            'color_info.*.images.array' => 'The :color images must be an array.',
            'color_info.*.images.min' => 'At least one image is required for the :color color.',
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
                if (preg_match('/translatable_info\.(\w+)\.name/', $field, $matches)) {
                    $lang = strtoupper($matches[1]);
                    $errors[] = str_replace(':lang', $lang, $message);
                } elseif (preg_match('/color_info\.(\d+)\.code/', $field, $matches)) {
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
        if (! in_array(($number % 100), [11, 12, 13])) {
            switch ($number % 10) {
                case 1: return $number.'ST';
                case 2: return $number.'ND';
                case 3: return $number.'RD';
            }
        }

        return $number.'TH';
    }
}
