<?php

namespace App\Enums;

enum OrderPaymentForType: int
{
    case ORDER = 0;

    case SHIPPING = 1;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            OrderPaymentForType::ORDER => 'Order',
            OrderPaymentForType::SHIPPING => 'Shipping',
        };
    }
}
