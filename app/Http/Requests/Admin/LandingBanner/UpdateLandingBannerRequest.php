<?php

namespace App\Http\Requests\Admin\LandingBanner;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class UpdateLandingBannerRequest extends FormRequest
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
            'active_banner_id' => ['integer', Rule::exists('landing_banners', 'id')],
            'deleted_banners' => ['array', 'min:1'],
            'deleted_banners.*' => ['integer', Rule::exists('landing_banners', 'id')],
        ];
    }

    /**
     * Get custom error messages for the defined validation rules.
     */
    public function messages(): array
    {
        return [
            'deleted_banners.array' => 'The deleted files must be an array.',
            'deleted_banners.*.integer' => 'Each deleted file ID must be an integer.',
            'deleted_banners.*.exists' => 'Each deleted file ID must exist in the files table.',
        ];
    }

    /**
     * Handle a failed validation attempt.
     *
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
