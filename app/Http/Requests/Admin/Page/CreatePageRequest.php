<?php

namespace App\Http\Requests\Admin\Page;

use App\Models\Page;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

final class CreatePageRequest extends FormRequest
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
            'pages' => ['required', 'array'],
            'pages.*.id' => [
                'integer',
                Rule::exists('pages', 'id'),
            ],
            'pages.*.link' => ['required', 'string'],
            'pages.*.translatable_info.*.name' => [
                'required',
                'max:64',
                'string',
                'distinct',
                Rule::unique('page_translations', 'name'),
            ],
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
            'pages.*.id.exists' => 'The selected page id is invalid.',
            'pages.*.translatable_info.*.name.required' => 'The page :lang name is required.',
            'pages.*.translatable_info.*.name.max' => 'The page :lang name may not be greater than 64 characters.',
            'pages.*.translatable_info.*.name.distinct' => 'The page :lang names must be unique.',
            'pages.*.translatable_info.*.name.unique' => 'The page :lang name has already been taken.',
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
                } else {
                    $errors[] = $message;
                }
            }
        }

        throw new HttpResponseException(response()->json([
            'errors' => $errors,
        ], 422));
    }
}
