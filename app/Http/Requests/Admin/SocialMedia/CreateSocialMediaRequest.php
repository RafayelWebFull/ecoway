<?php

namespace App\Http\Requests\Admin\SocialMedia;

use App\Enums\PriorityUserSocialEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateSocialMediaRequest extends FormRequest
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
            'social_media' => [
                Rule::requiredIf(
                    empty($this->deleted_socials)
                ),
                'array',
            ],
            'social_media.*.id' => [Rule::exists('social_media', 'id')],
            'social_media.*.type' => [
                Rule::requiredIf(
                    empty($this->deleted_socials)
                ),
                Rule::in(array_column(PriorityUserSocialEnum::cases(), 'value')),
            ],
            'social_media.*.link' => [
                Rule::requiredIf(
                    empty($this->deleted_socials)
                ),
                'string',
            ],
            'deleted_socials' => ['array'],
            'deleted_socials.*' => [Rule::exists('social_media', 'id')],
        ];
    }
}
