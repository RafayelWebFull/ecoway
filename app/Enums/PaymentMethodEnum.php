<?php

namespace App\Enums;

enum PaymentMethodEnum: int
{
    case E_WALLET = 0;

    case CASH = 1;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            PaymentMethodEnum::E_WALLET => 'E-Wallet',
            PaymentMethodEnum::CASH => 'Cash',
        };
    }
}
