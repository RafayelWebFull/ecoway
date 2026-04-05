<?php

namespace App\Enums;

enum WithdrawRequestTypeEnum: int
{
    case FOR_ORDER = 0;

    case FOR_DELIVERY = 1;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            WithdrawRequestTypeEnum::FOR_ORDER => 'For Order',
            WithdrawRequestTypeEnum::FOR_DELIVERY => 'For Delivery',
        };
    }
}
