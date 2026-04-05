<?php

namespace App\Http\Requests\Admin\Invoice;

use App\Enums\InvoiceTypeStatusEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ActivateInvoiceTypeStatusRequest extends FormRequest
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
            'old_type' => [Rule::in(array_column(InvoiceTypeStatusEnum::cases(), 'value'))],
            'new_type' => ['required', Rule::in(array_column(InvoiceTypeStatusEnum::cases(), 'value'))],
        ];
    }
}
