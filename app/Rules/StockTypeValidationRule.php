<?php

namespace App\Rules;

use App\Enums\RoleEnum;
use App\Enums\StockTypeEnum;
use App\Repository\UserRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class StockTypeValidationRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param Closure(string): PotentiallyTranslatedString $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (int) $value;

        if (in_array($value, [StockTypeEnum::STORE->value, StockTypeEnum::GENERAL->value])) {
            return;
        }

        $userRepository = app(UserRepositoryInterface::class);
        $user = $userRepository->find($value);

        $role = RoleEnum::BRANCH_ACCOUNT->value;

        if (! $user || ! $user->hasRole($role)) {
            $fail("The selected {$attribute} is invalid: user does not have the right access to this role.");
        }
    }
}
