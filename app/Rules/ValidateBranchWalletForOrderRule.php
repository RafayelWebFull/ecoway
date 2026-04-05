<?php

namespace App\Rules;

use App\Enums\TransactionCurrencyTypeEnum;
use App\Repository\ProductColorRepositoryInterface;
use App\Repository\WalletRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class ValidateBranchWalletForOrderRule implements ValidationRule
{
    protected int $currencyType;

    protected int $userId;

    public function __construct(int $currencyType, int $userId)
    {
        $this->currencyType = $currencyType;
        $this->userId = $userId;
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string): void  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $walletRepository = app(WalletRepositoryInterface::class);
        $productColorRepository = app(ProductColorRepositoryInterface::class);

        $sumOfCu = 0;
        $sumOfGFT = 0;

        foreach ($value as $item) {
            $productColor = $productColorRepository->find($item['id']);

            if (! $productColor) {
                $fail('Invalid product selected.');

                return;
            }

            $sumOfCu += ($productColor->product->price_cu * $item['quantity']);
            $sumOfGFT += ($productColor->product->price_gft * $item['quantity']);
        }

        $userIdToCheck = $this->currencyType === TransactionCurrencyTypeEnum::CU->value ? auth()->id() : $this->userId;

        $userWallet = $walletRepository->firstWhere([
            'user_id' => $userIdToCheck,
            'type' => $this->currencyType,
        ]);

        $userBalance = $userWallet->amount ?? 0;

        if ($this->currencyType === TransactionCurrencyTypeEnum::CU->value && $userBalance < $sumOfCu) {
            $fail('Insufficient CU balance.');
        }

        if ($this->currencyType === TransactionCurrencyTypeEnum::GFT->value && $userBalance < $sumOfGFT) {
            $fail('Insufficient GFT balance.');
        }
    }
}
