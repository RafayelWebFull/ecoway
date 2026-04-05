<?php

namespace App\Http\Requests\Admin\StaticTranslation;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetStaticTranslationRequest extends FormRequest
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
            'primary_language_code' => [
                'string',
                'required',
                Rule::exists('languages', 'locale'),
            ],
            'secondary_language_code' => [
                'string',
                'required',
                Rule::exists('languages', 'locale'),
                'different:primary_language_id',
            ],
            'content' => [
                'string',
                'min:2',
            ],
            'is_only_not_translated' => ['boolean'],
            'per_page' => ['integer', 'gte:0'],
            'page' => ['integer', 'gte:0'],
        ];
    }
}
