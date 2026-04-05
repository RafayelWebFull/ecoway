<?php

namespace App\Rules;

use App\Enums\CombineOrderValidStatusesEnum;
use App\Repository\OrderRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class UpdateCombineOrderValidationRule implements ValidationRule
{
    protected int $combineOrderId;

    public function __construct(int $combineOrderId)
    {
        $this->combineOrderId = $combineOrderId;
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $repository = app(OrderRepositoryInterface::class);
        $combineOrderId = $this->combineOrderId;
        $order = $repository->find($value);

        if ($order->combined_order_id === $combineOrderId) {
            return;
        }

        if (
            ! $order ||
            $order->combined_order_id ||
            ! CombineOrderValidStatusesEnum::tryFrom($order->status) ||
            $order->is_paid_for_delivery
        ) {
            $fail("The order number $value cannot be combined");
        }
    }
}
