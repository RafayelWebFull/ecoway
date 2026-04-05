<?php

namespace App\Enums;

enum TransactionTypeEnum: int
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
            TransactionTypeEnum::E_WALLET => 'E-Wallet',
            TransactionTypeEnum::CASH => 'Cash',
        };
    }
}
