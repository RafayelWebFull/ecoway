<?php

namespace App\Rules;

use App\Enums\OrderStatusEnum;
use App\Repository\OrderRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class CheckOrderForAddedProductValidationRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param Closure(string): PotentiallyTranslatedString $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $orderRepository = app(OrderRepositoryInterface::class);
        $order = $orderRepository->find($value);

        if (! $order) {
            $fail("The selected order is invalid.");
            return;
        }

        $invalidStatuses = [
            OrderStatusEnum::DELIVERED->value,
            OrderStatusEnum::CANCELED->value,
            OrderStatusEnum::RETURN->value,
        ];

        if (in_array($order->status, $invalidStatuses, true)) {
            $fail("You can't add a product to an order that is delivered, canceled, or returned.");
        }
    }
}
