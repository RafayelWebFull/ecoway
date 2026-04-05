<?php

namespace App\Enums;

enum WithdrawRequestReceiverEnum: int
{
    case ADMIN = 0;

    case DELIVERY = 1;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            WithdrawRequestReceiverEnum::ADMIN => 'Admin',
            WithdrawRequestReceiverEnum::DELIVERY => 'Delivery',
        };
    }
}
