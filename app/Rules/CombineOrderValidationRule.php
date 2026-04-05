<?php

namespace App\Rules;

use App\Enums\CombineOrderValidStatusesEnum;
use App\Repository\OrderRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class CombineOrderValidationRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $repository = app(OrderRepositoryInterface::class);

        $order = $repository->find($value);

        if (
            ! $order ||
            $order->combined_order_id ||
            ! CombineOrderValidStatusesEnum::tryFrom($order->status) ||
            ($order->shipping_amount !== $order->shipping_owing_amount) ||
            $order->is_paid_for_delivery
        ) {
            $fail("The order number $value cannot be combined");
        }
    }
}
