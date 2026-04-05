<?php

namespace App\Http\Requests\Admin\LandingSection;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class UpdateLandingSectionRequest extends FormRequest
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
            'translatable_info.*.title' => ['required', 'max:64', 'distinct'],
            'subsections' => ['array'],
            'subsections.*.id' => ['required', 'integer', Rule::exists('landing_sub_sections', 'id')],
            'subsections.*.translatable_info.*.title' => ['string', 'max:64'],
            'subsections.*.translatable_info.*.text' => ['string'],
            'subsections.*.files' => ['array'],
            'subsections.*.files.*' => ['required', 'image', 'mimes:jpeg,jpg,bmp,png,webp', 'max:2000'],
            'subsections.*.active_file_id' => ['integer', Rule::exists('files', 'id')],
            'subsections.*.deleted_files' => ['array'],
            'subsections.*.deleted_files.*' => ['integer', Rule::exists('files', 'id')],
        ];
    }

    /**
     * Get custom error messages for the defined validation rules.
     */
    public function messages(): array
    {
        return [
            'translatable_info.*.title.required' => 'The title field is required.',
            'translatable_info.*.title.max' => 'The title may not be greater than 64 characters.',
            'translatable_info.*.title.distinct' => 'Each title must be unique.',
            'subsections.*.id.required' => 'The subsection ID is required.',
            'subsections.*.id.integer' => 'The subsection ID must be an integer.',
            'subsections.*.id.exists' => 'The subsection ID must exist in the landing_sub_sections table.',
            'subsections.*.translatable_info.*.title.string' => 'The title must be a string.',
            'subsections.*.translatable_info.*.title.max' => 'The title may not be greater than 64 characters.',
            'subsections.*.translatable_info.*.text.string' => 'The text must be a string.',
            'subsections.*.files.required' => 'The files array is required.',
            'subsections.*.files.*.image' => 'Each file must be an image.',
            'subsections.*.files.*.mimes' => 'Each file must be a jpeg, jpg, bmp, png, or webp file.',
            'subsections.*.files.*.max' => 'Each file may not be greater than 2MB.',
            'subsections.*.active_file_id.integer' => 'The active file ID must be an integer.',
            'subsections.*.active_file_id.exists' => 'The active file ID must exist in the files table.',
            'subsections.*.deleted_files.array' => 'The deleted files must be an array.',
            'subsections.*.deleted_files.*.integer' => 'Each deleted file ID must be an integer.',
            'subsections.*.deleted_files.*.exists' => 'Each deleted file ID must exist in the files table.',
        ];
    }

    /**
     * Get custom error messages for the defined validation rules.
     * @throws ValidationException
     */
    protected function failedValidation(Validator $validator)
    {
        $errors = collect($validator->errors()->toArray())
            ->flatten()
            ->toArray();

        throw new ValidationException($validator, response()->json([
            'errors' => $errors,
        ], ResponseAlias::HTTP_UNPROCESSABLE_ENTITY));
    }
}
