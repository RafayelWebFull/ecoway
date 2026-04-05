<?php

namespace App\Rules;

use App\Repository\StockRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class UnloadProductFromStockValidationRule implements ValidationRule
{
    protected int $type;

    protected int $productColorId;

    public function __construct($type, $productColorId)
    {
        $this->type = $type;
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
        $count = $stockRepository->firstWhere([
            'product_color_id' => $this->productColorId,
            'type' => $this->type,
        ])->count;

        if (! $count || $count < $value) {
            //TODO It will be Translatable
            $fail('There is not enough product in stock for Unload!');
        }
    }
}
