<?php

namespace App\Rules;

use App\Enums\RoleEnum;
use App\Repository\UserRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class BranchStockUserRoleValidationRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $role = RoleEnum::BRANCH_ACCOUNT->value;
        $userRepository = app(UserRepositoryInterface::class);
        $user = $userRepository->find($value);

        if ((int) $value !== -1 && (! $user || ! $user->hasRole($role))) {
            $fail('User does not have the right access to this role.');
        }
    }
}
