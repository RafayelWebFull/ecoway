<?php

namespace App\Http\Requests\BranchAccount;

use App\Models\Stock;
use App\Rules\ValidateReturnOrderProductCountRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateReturnProductOrderRequest extends FormRequest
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
            'stocks' => ['required', 'array', new ValidateReturnOrderProductCountRule()],
            'stocks.*.stock_id' => ['required', 'integer', Rule::exists(Stock::class, 'id')],
            'stocks.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }
}
