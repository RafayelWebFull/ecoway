<?php

namespace App\Rules;

use App\Enums\StockTypeEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Repository\ProductColorRepositoryInterface;
use App\Repository\StockRepositoryInterface;
use App\Repository\UserProductColorAvailabilityRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class ValidateProductColorQuantityForBranchOrder implements ValidationRule
{
    protected int $productColorId;
    protected int $branchId;
    protected int $branchStockType;

    protected int $currencyType;

    public function __construct(int $productColorId, int $branchId, int $branchStockType, int $currencyType)
    {
        $this->productColorId = $productColorId;
        $this->branchId = $branchId;
        $this->branchStockType = $branchStockType;
        $this->currencyType = $currencyType;
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $stockRepository = app(StockRepositoryInterface::class);
        $productColorRepository = app(ProductColorRepositoryInterface::class);
        $userProductColorAvailabilityRepository = app(UserProductColorAvailabilityRepositoryInterface::class);
        $userId = auth()->id();
        $userProductColorAvailability = $userProductColorAvailabilityRepository->firstWhere([
            'user_id' => $userId,
            'product_color_id' => $this->productColorId,
        ]);
        $productColor = $productColorRepository->find($this->productColorId);
        $productColorStock = $stockRepository->firstWhere([
            'product_color_id' => $this->productColorId,
            'type' => StockTypeEnum::BRANCH->value,
            'user_id' => $this->branchId,
            'branch_stock_type' => $this->branchStockType,
        ]);

        if ($this->currencyType === TransactionCurrencyTypeEnum::GFT->value) {
            $availableGft = $userProductColorAvailability->gft_quantity ?? $productColor->available_gft;
            if ($availableGft < $value) {
                $fail("This product is not available in the requested quantity.");
                return;
            }
        }

        if ($this->currencyType === TransactionCurrencyTypeEnum::CU->value) {
            $availableCu = $userProductColorAvailability->quantity ?? $productColor->available_quantity;
            if ($availableCu < $value) {
                $fail("This product is not available in the requested quantity.");
                return;
            }
        }

        $availability = max(
            min($productColorStock->count ?? 0, ($userProductColorAvailability->quantity ?? $productColor->available_quantity)),
            min($productColorStock->count ?? 0, ($userProductColorAvailability->gft_quantity ?? $productColor->available_gft)),
        );

        if (! $productColorStock ||
            ! $productColor ||
            ($value > $productColorStock->count) ||
            ($value > $productColor->available_quantity && $value > $productColor->available_gft) ||
            (
                $availability < $value
            )
        ) {
            $fail('The quantity exceeds the available quantity for this product color.');
        }
    }
}
