<?php

namespace App\Http\Requests\Admin\Notification;

use App\Enums\NewNotificationTypeEnum;
use App\Enums\Rank\RanksEnum;
use App\Enums\RoleEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateNewNotificationRequest extends FormRequest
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
            'translatable_info.*.text' => [
                'required',
                'max:255',
                'distinct',
            ],
            'is_priority' => ['boolean'],
            'is_active' => ['boolean'],
            'is_inactive' => ['boolean'],
            'ranks' => ['array'],
            'ranks.*' => ['integer', Rule::in(array_map(fn ($enum) => $enum->value, RanksEnum::cases()))],
            'roles' => ['array'],
            'roles.*' => ['integer', Rule::in(array_map(fn ($enum) => $enum->value, RoleEnum::cases()))],
            'regions' => ['array'],
            'regions.*' => ['integer', Rule::exists('local_country_regions', 'id')],
        ];
    }
}
