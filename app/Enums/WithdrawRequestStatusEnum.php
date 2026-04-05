<?php

namespace App\Enums;

enum WithdrawRequestStatusEnum: int
{
    case NOT_PAID = 0;

    case PAID = 1;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            WithdrawRequestStatusEnum::NOT_PAID => 'Not Paid',
            WithdrawRequestStatusEnum::PAID => 'Paid',
        };
    }
}
