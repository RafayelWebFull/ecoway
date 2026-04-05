<?php

namespace App\Http\Requests\MarketingInformationPage;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateMarketingInformationPageRequest extends FormRequest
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
            'translatable_info' => ['required', 'array'],
            'translatable_info.*.title' => [
                'max:3000',
                'required',
                'distinct',
                Rule::unique('marketing_inf_page_translations'),
            ],
            'translatable_info.*.link' => [
                'max:3000',
                'required',
            ],
            'sub_pages' => ['array'],
            'sub_pages.*.file' => ['required', 'image', 'mimes:jpeg,jpg,bmp,png,webp', 'max:2000'],
            'sub_pages.*.link' => ['required', 'string'],
        ];
    }
}
