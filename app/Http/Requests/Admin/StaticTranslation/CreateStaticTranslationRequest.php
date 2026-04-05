<?php

namespace App\Http\Requests\Admin\StaticTranslation;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateStaticTranslationRequest extends FormRequest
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
            'static_translation_key_id' => ['required', Rule::exists('static_translations', 'id')],
            'language_id' => ['required', Rule::exists('languages', 'id')],
            'content' => ['required'],
        ];
    }
}
