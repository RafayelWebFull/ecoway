<?php

namespace App\Enums;

enum DeliveryPaidByEnum: int
{
    case BY_PAYER = 0;

    case BY_WEBSITE = 1;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            DeliveryPaidByEnum::BY_PAYER => 'By Payer',
            DeliveryPaidByEnum::BY_WEBSITE => 'BY Website',
        };
    }
}
