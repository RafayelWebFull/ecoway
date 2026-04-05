<?php

namespace App\Rules;

use App\Enums\OrderStatusEnum;
use App\Repository\OrderRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class CancelOrderByPartnerValidationRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $orderRepository = app(OrderRepositoryInterface::class);

        $order = $orderRepository->find($value);

        if (
            ! $order ||
            auth()->id() !== $order->user_id ||
            $order->status !== OrderStatusEnum::CONFIRMED->value ||
            ! isCancellable($order->created_at)
        ) {
            $fail("The order number $value cannot be canceled!");
        }
    }
}
