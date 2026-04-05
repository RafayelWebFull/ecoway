<?php

namespace App\Rules;

use App\Enums\OrderStatusEnum;
use App\Repository\CombinedOrderRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class PayForCombineDeliveryValidationRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param Closure(string): PotentiallyTranslatedString $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $combineOrderRepository = app(CombinedOrderRepositoryInterface::class);

        $combineOrder = $combineOrderRepository->find($value);

        if (
            ! $combineOrder ||
            $combineOrder->status === OrderStatusEnum::CANCELED->value ||
            $combineOrder->status === OrderStatusEnum::DELIVERED->value ||
            $combineOrder->is_paid_by_receiver_wallet ||
            $combineOrder->is_paid_for_delivery
        ) {
            $fail('You cannot pay for this delivery: the order is either canceled, already paid by receiver, or already paid by the company.');
        }
    }
}
