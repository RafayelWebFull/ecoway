<?php

namespace App\Enums;

enum BonusCalculationStatusEnum: int
{
    case CALCULATING = 0;
    case CALCULATED = 1;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            BonusCalculationStatusEnum::CALCULATING => 'Calculating',
            BonusCalculationStatusEnum::CALCULATED => 'Calculated',
        };
    }
}
