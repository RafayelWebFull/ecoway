<?php

namespace App\Http\Requests\Admin\MentorHistory;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GetUserMentorsHistoryRequest extends FormRequest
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
            'user_ssid' => [
                'required',
                'integer',
                Rule::exists('users', 'ssid'),
            ],
            'per_page' => ['integer', 'gte:0'],
            'page' => ['integer', 'gte:0'],
        ];
    }
}
