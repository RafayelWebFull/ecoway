<?php

namespace App\Http\Requests\UpdateProfileRequest;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RejectUpdateRequestRequest extends FormRequest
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
            'update_profile_request_id' => [
                'required',
                Rule::exists('update_profile_requests', 'id'),
            ],
            'fields' => ['required', 'array', 'min:1'],
        ];
    }
}
