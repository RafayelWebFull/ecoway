<?php

namespace App\Http\Requests\Admin\NotificationType;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateNotificationTypeRequest extends FormRequest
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
            'is_active' => ['boolean'],
            'translatable_info.*.text' => [
                'max:255',
                'string',
                'distinct',
                Rule::unique('notification_type_translations', 'translation')
                    ->ignore($this->route('notification_type'), 'notification_type_id'),
            ],
        ];
    }
}
