<?php

namespace App\Enums;

enum TransactionActionEnum: int
{
    case DEPOSIT = 0;

    case WITHDRAWAL = 1;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            TransactionActionEnum::DEPOSIT => 'Deposit',
            TransactionActionEnum::WITHDRAWAL => 'Withdrawal',
        };
    }
}
