<?php

namespace App\Http\Requests\Admin\PrivacyManagement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdatePrivacyManagementPageRequest extends FormRequest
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
        $rules = [
            'pages' => ['required', 'array'],
            'pages.*.id' => ['required', Rule::exists('privacy_management_pages', 'id')],
            'pages.*.translatable_info.*.text' => [
                'required',
                'string',
            ],
        ];

        foreach ($this->input('pages', []) as $index => $pageData) {
            foreach ($pageData['translatable_info'] as $translationIndex => $translatableInfo) {
                $rules["pages.{$index}.translatable_info.{$translationIndex}.title"] = [
                    'required',
                    'max:64',
                    'string',
                    'distinct',
                    Rule::unique('privacy_management_page_translations', 'title')
                        ->ignore($pageData['id'], 'privacy_management_page_id'),  // Ignore the current translation based on page id
                ];
            }
        }

        return $rules;
    }

}
