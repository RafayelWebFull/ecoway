<?php

namespace App\Enums;

enum PeriodCompleteEnum: int
{
    case NOT_CALCULATED   = 0;
    case CALCULATED       = 1;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            PeriodCompleteEnum::NOT_CALCULATED => 'Not Calculated Period',
            PeriodCompleteEnum::CALCULATED     => 'Calculated Period',
        };
    }
}
