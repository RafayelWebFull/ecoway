<?php

namespace App\Rules;

use App\Enums\StockOrderStatusEnum;
use App\Repository\Eloquent\StockOrderRepository;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class StockOrderStatusValidationRule implements ValidationRule
{
    protected int $stockOrderId;

    public function __construct(int $stockOrderId)
    {
        $this->stockOrderId = $stockOrderId;
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $stockOrder = app(StockOrderRepository::class)->find($this->stockOrderId);

        if (! $stockOrder ||
            ! in_array($stockOrder->status, [StockOrderStatusEnum::NEW->value, StockOrderStatusEnum::RETURNED->value], true)) {
            $fail('This Stock Order cannot be updated.');
        }
    }
}
