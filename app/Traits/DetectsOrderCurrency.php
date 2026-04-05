<?php

namespace App\Traits;

use App\Enums\PaymentMethodEnum;
use App\Enums\TransactionCurrencyTypeEnum;

trait DetectsOrderCurrency
{
    protected function getOrderCurrency(object $order): array
    {
        if ($order->order_owing_amount === $order->order_amount) {
            // No payment made — assume CASH only
            return [PaymentMethodEnum::CASH->label()];
        }

        if ((float) $order->order_owing_amount == 0) {
            // Fully paid — determine currency used
            return match ($order->order_payment_currency_type) {
                TransactionCurrencyTypeEnum::GFT->value => [TransactionCurrencyTypeEnum::GFT->label()],
                TransactionCurrencyTypeEnum::CU->value => [TransactionCurrencyTypeEnum::CU->label()],
                default => [PaymentMethodEnum::CASH->label(), TransactionCurrencyTypeEnum::CU->label()],
            };
        }

        // Partial payment — assume hybrid (CASH + CU)
        return [PaymentMethodEnum::CASH->label(), TransactionCurrencyTypeEnum::CU->label()];
    }
}
