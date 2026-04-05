<?php

namespace App\Http\Requests\InformationManagementPage;

use App\Enums\InformationManagementPageType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateInformationManagementPageRequest extends FormRequest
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
            'type' => [
                'string',
                Rule::in(array_column(InformationManagementPageType::cases(), 'value')),
            ],
            'translatable_info.*.title' => [
                'max:64',
                'distinct',
                Rule::unique('inf_management_page_translations')
                    ->ignore($this->route('information_management_page')->id, 'inf_management_id'),
            ],
            'translatable_info.*.link' => [
                'max:128',
                'string',
            ],
            'translatable_info.*.text' => [
                'string',
            ],
        ];
    }
}
