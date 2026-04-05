<?php

namespace App\Rules;

use App\Repository\StockRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class MoveProductToAnotherStockCountValidationRule implements ValidationRule
{
    protected ?int $typeFrom;

    protected int $productColorId;

    public function __construct($typeFrom, $productColorId)
    {
        $this->typeFrom = $typeFrom;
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

        if ($this->typeFrom !== null) {
            $stock = $stockRepository->firstWhere([
                'product_color_id' => $this->productColorId,
                'type' => $this->typeFrom,
            ]);

            if (! isset($stock) || $stock->count < $value) {
                //TODO It will be Translatable
                $fail('This product has no stock or there is not enough product in stock for move!');
            }
        }
    }
}
