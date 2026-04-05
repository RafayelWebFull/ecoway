<?php

namespace App\Http\Requests\Admin\Language;

use App\Rules\CreateLanguageValidationRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateLanguageRequest extends FormRequest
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
            'country_id' => [
                'required',
                Rule::exists('countries', 'id'),
                new CreateLanguageValidationRule(),
            ],
            'nickname' => ['required', Rule::unique('languages', 'nickname')],
        ];
    }
}
