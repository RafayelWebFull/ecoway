<?php

namespace App\Rules;

use App\Enums\UserActivityEnum;
use App\Repository\UserRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class RetiredStatusValidationRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  string  $attribute
     * @param  mixed   $value
     * @param Closure(string): PotentiallyTranslatedString $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $userRepository = app(UserRepositoryInterface::class);

        $user = $userRepository->firstWhere(['ssid' => $value]);

        if (! $user) {
            $fail('No user found with this SSID.');
            return;
        }

        if ($user->retired === UserActivityEnum::READY_TO_RETIRE->value) {
            $fail('This user is already retired.');
        }
    }
}
