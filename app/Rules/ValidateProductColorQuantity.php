<?php

namespace App\Rules;

use App\Enums\StockTypeEnum;
use App\Repository\ProductColorRepositoryInterface;
use App\Repository\StockRepositoryInterface;
use App\Repository\UserProductColorAvailabilityRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class ValidateProductColorQuantity implements ValidationRule
{
    protected int $productColorId;

    public function __construct(int $productColorId)
    {
        $this->productColorId = $productColorId;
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
            'type' => StockTypeEnum::STORE->value,
        ]);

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
