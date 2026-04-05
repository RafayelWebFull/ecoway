<?php

namespace App\Http\Requests\MarketingInformationPage;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateMarketingInformationPageRequest extends FormRequest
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
            'translatable_info' => ['array'],
            'translatable_info.*.title' => [
                'max:3000',
                'distinct',
                Rule::unique('marketing_inf_page_translations')
                    ->ignore($this->route('marketing_information_page')->id, 'marketing_inf_page_id'),
            ],
            'translatable_info.*.link' => [
                'max:3000',
                'string',
            ],
            'sub_pages' => ['array'],
            'sub_pages.*.id' => ['integer', Rule::exists('marketing_inf_sub_pages', 'id')],
            'sub_pages.*.file' => ['image', 'mimes:jpeg,jpg,bmp,png,webp', 'max:2000'],
            'sub_pages.*.link' => ['string', 'max:3000'],
            'deleted_sub_pages' => ['array'],
            'deleted_sub_pages.*' => ['integer', Rule::exists('marketing_inf_sub_pages', 'id')],
        ];
    }
}
