<?php

namespace App\Enums;

enum CombineOrderValidStatusesEnum: int
{
    case CONFIRMED = 0;

    case PROCESSING = 1;

    case HOLD = 2;

    case WAITING = 3;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            CombineOrderValidStatusesEnum::CONFIRMED => 'Confirmed',
            CombineOrderValidStatusesEnum::PROCESSING => 'Processing',
            CombineOrderValidStatusesEnum::HOLD => 'Hold',
            CombineOrderValidStatusesEnum::WAITING => 'Waiting',
        };
    }
}
