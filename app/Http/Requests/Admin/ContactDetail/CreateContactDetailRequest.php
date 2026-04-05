<?php

namespace App\Http\Requests\Admin\ContactDetail;

use App\Enums\ContactDetailTypeEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateContactDetailRequest extends FormRequest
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
            'contact_info' => ['array'],
            'deleted_contacts' => ['array'],
            'deleted_contact_types' => ['array'],
        ];

        foreach ($this->input('contact_info', []) as $key => $info) {

            $rules["contact_info.$key.id"] = [
                Rule::exists('contact_details', 'id'),
            ];

            foreach ($info['translatable_info'] ?? [] as $transKey => $transInfo) {
                $rules["contact_info.$key.translatable_info.$transKey.name"] = [
                    'string',
                    'distinct',
                ];
            }

            if (isset($info['contacts'])) {
                foreach ($info['contacts'] as $contactKey => $contact) {
                    $rules["contact_info.$key.contacts.$contactKey.id"] = [
                        Rule::exists('contact_detail_types', 'id'),
                    ];

                    $rules["contact_info.$key.contacts.$contactKey.type"] = [
                        'required',
                        Rule::in(array_map(fn ($enum) => $enum->value, ContactDetailTypeEnum::cases())),
                    ];

                    $rules["contact_info.$key.contacts.$contactKey.contact"] = [
                        'string',
                        Rule::when(
                            (int) $contact['type'] === ContactDetailTypeEnum::EMAIL->value,
                            ['email'],
                        ),
                        Rule::requiredIf((int) $contact['type'] !== ContactDetailTypeEnum::ADDITIONAL->value),
                    ];

                    $rules["contact_info.$key.contacts.$contactKey.translatable_info"] = [
                        'array',
                        Rule::when(
                            (int) $contact['type'] === ContactDetailTypeEnum::ADDITIONAL->value,
                            ['required'],
                        ),
                    ];
                }
            }
        }

        return $rules;
    }
}
