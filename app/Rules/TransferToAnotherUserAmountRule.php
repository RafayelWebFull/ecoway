<?php

namespace App\Rules;

use App\Enums\WalletTypeEnum;
use App\Repository\WalletRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class TransferToAnotherUserAmountRule implements ValidationRule
{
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
            'type' => WalletTypeEnum::GENERAL->value,
            'is_active' => true,
        ]);

        if (! isset($userWallet)) {
            $fail('Your wallet was blocked. Impossible to transfer to another user.');
            return;
        }

        if ((float) $userWallet->amount < (float) $value) {
            $fail('The amount to be sent must be less than or equal the amount in your wallet.');
        }
    }
}
