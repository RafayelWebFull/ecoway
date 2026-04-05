<?php

namespace App\Rules;

use App\Repository\StockRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class ValidateReturnOrderProductCountRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $stockRepository = app(StockRepositoryInterface::class);

        foreach ($value as $stockItem) {
            $stock = $stockRepository->find($stockItem['stock_id']);

            if (! $stock || $stock->count < $stockItem['quantity']) {
                $fail("Stock $stockItem[stock_id] is out of stock");
            }
        }
    }
}
