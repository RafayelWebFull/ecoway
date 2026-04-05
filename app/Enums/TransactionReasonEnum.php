<?php

namespace App\Enums;

enum TransactionReasonEnum: int
{
    case SHIPPING = 0;

    case ORDER = 1;

    case TRANSFER = 2;

    case BONUS = 3;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            TransactionReasonEnum::SHIPPING => 'Shipping',
            TransactionReasonEnum::ORDER => 'Order',
            TransactionReasonEnum::TRANSFER => 'Transfer',
            TransactionReasonEnum::BONUS => 'Bonus',
        };
    }
}
