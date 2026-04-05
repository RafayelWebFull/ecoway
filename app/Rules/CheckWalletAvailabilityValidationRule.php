<?php

namespace App\Rules;

use App\Repository\WalletRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class CheckWalletAvailabilityValidationRule implements ValidationRule
{
    protected int $walletType;

    public function __construct(int $walletType)
    {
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

        $userWallet = $repository->firstWhere([
            'user_id' => auth()->id(),
            'type' => $this->walletType,
            'is_active' => true,
        ]);

        if (! isset($userWallet)) {
            $fail('Your wallet was blocked. Impossible to create order.');
        }
    }
}
