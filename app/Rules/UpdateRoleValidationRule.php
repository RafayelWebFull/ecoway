<?php

namespace App\Rules;

use App\Enums\RoleEnum;
use App\Repository\UserRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class UpdateRoleValidationRule implements ValidationRule
{
    protected int $userId;

    public function __construct(int $userId)
    {
        $this->userId = $userId;
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $repository = app(UserRepositoryInterface::class);
        $user = $repository->find($this->userId);
        $userRole = $user->getRole();

        if (
            ! $userRole ||
            $userRole === (int) $value ||
            (int) $value === RoleEnum::SUPER_ADMIN->value
        ) {
            $fail("The partner can't be assigned roles.");
        }
    }
}
