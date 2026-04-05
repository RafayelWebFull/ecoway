<?php

namespace App\Http\Requests\Admin\Promotion;


use App\Rules\ContainsValidJsonArrayRule;
use App\Rules\GetPromtionAndValidateDynamicLanguagesRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class PromotionUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {

        return [
            'geo_filter' => ['nullable', 'array', new ContainsValidJsonArrayRule],
            'geo_filter.*' => ['required_with:geo_filter', 'array'],
            'geo_filter.*.*' => ['required_with:geo_filter'],
            'priority' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after:start_date'],
            'personal_pv_terms' => ['array'],
            'personal_pv_terms.to_pv' => ['required_with:personal_pv_terms', 'numeric', 'min:1', 'gt:personal_pv_terms.from_pv'],
            'personal_pv_terms.from_pv' => ['required_with:personal_pv_terms', 'numeric', 'min:1', 'lt:personal_pv_terms.to_pv'],
            'personal_pv_terms.period' => ['required_with:personal_pv_terms', 'numeric', 'min:0'],
            'access_list' => ['nullable', 'array', 'min:1'],
            'branch_restrictions' => ['nullable', 'array', 'min:1'],
            'products' => ['nullable', 'array', 'min:1'],
            'products.*' => ['required_with:products', 'min:1'],
            'products.*.discount' => ['nullable', 'required_with:products', 'numeric', 'min:0'],
            'products.*.limit' => ['nullable', 'numeric'],
            'products.*.cu' => ['nullable', 'required_with:products', 'numeric', 'min:0'],
            'products.*.pv' => ['nullable', 'required_with:products', 'numeric', 'min:0'],
            'language_code' => ['required', 'string', Rule::exists('languages', 'locale')],
            'description' => ['sometimes', 'array', new GetPromtionAndValidateDynamicLanguagesRule($this->getPromotionType())],
            'banner' => ['sometimes', 'file'],
            'banner.*' => ['required_with:banner', 'image', 'mimes:jpeg,jpg,bmp,png,webp', 'max:2000'],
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
            'access_list' => 'Access list',
            'branch_restrictions' => 'Branch restrictions',
            'geo_filter' => 'Geo filter',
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
            'geo_filter.array' => 'Geo filter must be an array.',
            'geo_filter.*.array' => 'Each geo filter item must be an array.',
            'geo_filter.*.*.required_with' => 'Geo filter values cannot be empty.',

            'priority.integer' => 'Priority must be a number.',
            'priority.min' => 'Priority cannot be negative.',

            'is_active.boolean' => 'Active status must be true or false.',

            'start_date.date' => 'Start date is not valid.',
            'end_date.date' => 'End date is not valid.',
            'end_date.after' => 'End date must be after start date.',

            'personal_pv_terms.array' => 'Personal PV terms must be an array.',

            'personal_pv_terms.to_pv.required_with' => 'The PV "to" value is required.',
            'personal_pv_terms.to_pv.numeric' => 'The PV "to" value must be a number.',
            'personal_pv_terms.to_pv.min' => 'The PV "to" value must be at least 1.',
            'personal_pv_terms.to_pv.gt' => 'The PV "to" value must be greater than the PV "from" value.',

            'personal_pv_terms.from_pv.required_with' => 'The PV "from" value is required.',
            'personal_pv_terms.from_pv.numeric' => 'The PV "from" value must be a number.',
            'personal_pv_terms.from_pv.min' => 'The PV "from" value must be at least 1.',
            'personal_pv_terms.from_pv.lt' => 'The PV "from" value must be less than the PV "to" value.',

            'personal_pv_terms.period.required_with' => 'The period value is required.',
            'personal_pv_terms.period.numeric' => 'Period must be a number.',
            'personal_pv_terms.period.min' => 'Period must be 0 or higher.',

            'access_list.array' => 'Access list must be an array.',
            'access_list.min' => 'At least one access entry is required.',

            'branch_restrictions.array' => 'Branch restrictions must be an array.',
            'branch_restrictions.min' => 'At least one branch restriction is required.',

            'products.array' => 'Products must be an array.',
            'products.min' => 'At least one product is required.',
            'products.*.required_with' => 'Each product item must contain data.',
            'products.*.discount.numeric' => 'Discount must be a number.',
            'products.*.discount.min' => 'Discount cannot be negative.',
            'products.*.limit.numeric' => 'Limit must be a number.',
            'products.*.cu.numeric' => 'CU must be a number.',
            'products.*.cu.min' => 'CU cannot be negative.',
            'products.*.pv.numeric' => 'PV must be a number.',
            'products.*.pv.min' => 'PV cannot be negative.',

            'language_code.required' => 'Language code is required.',
            'language_code.string' => 'Language code must be text.',
            'language_code.exists' => 'Selected language code is invalid.',

            'description.array' => 'Description must be an array.',
            'description.*.required_with' => 'Description text cannot be empty.',
            'description.*.string' => 'Description text must be a string.',

            'banner.file' => 'Banner must be a file.',
            'banner.*.required_with' => 'Banner file is required.',
            'banner.*.image' => 'Banner must be an image.',
            'banner.*.mimes' => 'Banner must be jpeg, jpg, bmp, png or webp.',
            'banner.*.max' => 'Banner size may not exceed 2MB.',
        ];
    }

    private function getPromotionType(): int
    {
        return (int) $this->route('promotion');
    }

}
