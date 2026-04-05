<?php

namespace App\Traits;

use App\Enums\WithdrawRequestTypeEnum;

trait CalculateWithdrawRequestsAmountTrait
{
    public function calculateWithdrawAmount(object $withdrawRequest, string $withField, int $type): float
    {
        $amount = 0.0;
        $isForDelivery = $type === WithdrawRequestTypeEnum::FOR_DELIVERY->value;
        $isForOrder = $type === WithdrawRequestTypeEnum::FOR_ORDER->value;

        foreach ($withdrawRequest->{$withField} as $order) {
            if (
                $isForDelivery &&
                $order->combinedOrder &&
                $order->combinedOrder->main_order_id !== $order->id
            ) {
                continue;
            }

            $amount += $isForOrder
                ? (float) $order->order_owing_amount
                : getDeliveryPaidByWebsite($order);
        }

        return $amount;
    }
}

