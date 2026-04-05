<?php

namespace App\Rules;

use App\Repository\UserRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class WarehouseIdFilterValidationRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $userRepository = app(UserRepositoryInterface::class);

        if ((int) $value !== -1 && ! $userRepository->whereExists(['id' => $value])) {
            $fail('The selected warehouse_id is invalid.');
        }
    }
}
