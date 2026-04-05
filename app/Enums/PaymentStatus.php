<?php

namespace App\Enums;

enum PaymentStatus: int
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
            PaymentStatus::NOT_PAID => 'Not Paid',
            PaymentStatus::PAID => 'Paid',
        };
    }
}
