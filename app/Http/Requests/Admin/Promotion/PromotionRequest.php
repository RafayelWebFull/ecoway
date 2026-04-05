<?php

namespace App\Http\Requests\Admin\Promotion;


use App\Rules\ValidateDynamicLanguagesRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Enums\PromotionTypeEnum;
use Illuminate\Validation\Rule;

final class PromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'geo_filter' => ['required', 'array'],
            'type' => ['required', 'integer', 'in:' . implode(',', array_column(PromotionTypeEnum::cases(), 'value'))],
            'priority' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'personal_pv_terms' => ['nullable', 'array'],
            'personal_pv_terms.to_pv'   => ['nullable', 'numeric', 'min:0'],
            'personal_pv_terms.from_pv' => ['nullable', 'numeric', 'min:0'],
            'personal_pv_terms.period'  => ['nullable', 'numeric', 'min:0'],
            'access_list' => ['array', 'required'],
            'branch_restrictions' => ['array', 'required'],
            'products' => ['required', 'array'],
            'products.*' => ['required_with:products'],
            'products.*.discount' => ['required', 'numeric', 'min:1'],
            'products.*.limit' => ['nullable', 'numeric'],
            'products.*.cu' => ['required', 'numeric', 'min:0'],
            'products.*.pv' => ['required', 'numeric', 'min:0'],
            'description' => [
                'required_if:type,' . PromotionTypeEnum::GROUP_DISCOUNT->value,
                new ValidateDynamicLanguagesRule($this->input('type'))
            ],
            'banner' => [
                'required_if:type,' . PromotionTypeEnum::GROUP_DISCOUNT->value,
                'file'],
            'banner.*' => ['required_with:banner', 'image', 'mimes:jpeg,jpg,bmp,png,webp', 'max:2000'],
            'language_code' => ['required', 'string', Rule::exists('languages', 'locale')],
        ];
    }
    protected function prepareForValidation(): void
    {
        $this->merge([
            'branch_restrictions' => $this->decodeIfJson($this->branch_restrictions),
            'geo_filter' => $this->decodeIfJson($this->geo_filter),
            'products' => $this->decodeIfJson($this->products),
        ]);

        if (is_string($this->personal_pv_terms)) {
            $this->merge([
                'personal_pv_terms' => json_decode($this->personal_pv_terms, true)
            ]);
        }
    }

    private function decodeIfJson($value)
    {
        return is_string($value) ? json_decode($value, true) : $value;
    }

    public function attributes(): array
    {
        return [
            'access_list' => 'access list',
            'branch_restrictions' => 'branch restrictions',
            'geo_filter' => 'geo filter',
            'personal_pv_terms.from_pv' => 'From PV',
            'personal_pv_terms.to_pv' => 'To PV',
            'personal_pv_terms.period' => 'Period',
            'products.*.discount' => 'discount',
            'products.*.limit' => 'limit',
            'products.*.cu' => 'CU',
            'products.*.pv' => 'PV',
            'banner.*' => 'banner image'
        ];
    }

    public function messages(): array
    {
        return [
            'language_code.required' => 'Language code is required.',
            'language_code.string'   => 'Language code must be a string.',
            'language_code.exists'   => 'Language code must be a valid language.',

            'type.required' => 'Promotion type is required.',
            'type.integer'  => 'Promotion type must be an integer.',
            'type.in'       => 'Promotion type has invalid value.',

            'priority.required' => 'Priority is required.',
            'priority.integer'  => 'Priority must be a number.',
            'priority.min'      => 'Priority cannot be negative.',

            'start_date.required' => 'Start date is required.',
            'start_date.date'     => 'Start date must be a valid date.',

            'end_date.required' => 'End date is required.',
            'end_date.date'     => 'End date must be a valid date.',
            'end_date.after'    => 'End date must be after start date.',

            'geo_filter.required' => 'Select country/region.',
            'geo_filter.array'    => 'Geo filter must be an array.',

            'access_list.required' => 'Access list is required.',
            'access_list.array'    => 'Access list must be an array.',

            'branch_restrictions.required' => 'Branch list is required.',
            'branch_restrictions.array'    => 'Branch list must be an array.',

            'products.required'      => 'Product list is required.',
            'products.array'         => 'Product list must be an array.',
            'products.*.required_with' => 'Each product must be specified.',
            'products.*.discount.required' => 'Discount is required.',
            'products.*.discount.numeric'  => 'Discount must be a number.',
            'products.*.limit.numeric'     => 'Limit must be numeric.',
            'products.*.cu.required'       => 'CU is required.',
            'products.*.cu.numeric'        => 'CU must be numeric.',
            'products.*.pv.required'       => 'PV is required.',
            'products.*.pv.numeric'        => 'PV must be numeric.',

            'personal_pv_terms.required' => 'PV terms are required.',
            'personal_pv_terms.array'    => 'PV terms must be a valid structure.',
            'personal_pv_terms.to_pv.required'   => 'To PV is required.',
            'personal_pv_terms.to_pv.numeric'    => 'To PV must be numeric.',
            'personal_pv_terms.from_pv.required' => 'From PV is required.',
            'personal_pv_terms.from_pv.numeric'  => 'From PV must be numeric.',
            'personal_pv_terms.period.required'  => 'Period is required.',
            'personal_pv_terms.period.numeric'   => 'Period must be numeric.',
            'personal_pv_terms.period.min' => 'The Period field must be selected',

            'banner.file' => 'Banner must be a file.' ,
            'banner.required_if' => 'Banner required if promotion type is ' . PromotionTypeEnum::GROUP_DISCOUNT->label(),
            'banner.*.required_with' => 'Banner image is required.',
            'banner.*.image' => 'Banner must be an image.',
            'banner.*.mimes' => 'Banner must be jpeg, jpg, bmp, png or webp.',
            'banner.*.max'   => 'Banner image must be less than 2MB.',
        ];
    }

}
