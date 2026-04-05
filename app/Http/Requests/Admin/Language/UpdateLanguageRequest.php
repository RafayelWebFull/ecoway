<?php

namespace App\Http\Requests\Admin\Language;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateLanguageRequest extends FormRequest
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
        $languageId = $this->route('language');
        return [
            'nickname' => [Rule::unique('languages', 'nickname')->ignore($languageId, 'id')],
            'is_active' => ['boolean'],
        ];
    }
}
