<?php

namespace App\Rules;

use App\Repository\WalletRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class CheckAmountAvailabilityValidationRule implements ValidationRule
{
    protected int $userId;

    protected int $walletType;

    public function __construct(int $userId, int $walletType)
    {
        $this->userId = $userId;
        $this->walletType = $walletType;
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $repository = app(WalletRepositoryInterface::class);

        $availableAmount = $repository->firstWhere([
            'user_id' => $this->userId,
            'type' => $this->walletType,
        ])->amount;

        if ($availableAmount < $value) {
            $fail('The amount to be sent must be less than or equal the amount in your wallet.');
        }
    }
}
