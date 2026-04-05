<?php

namespace App\Enums;

enum ChangeableStatusEnum: int
{
    case CONFIRMED = 0;

    case PROCESSING = 1;

    case HOLD = 2;

    case WAITING = 3;

    case SHIPPED = 4;

    case ON_THE_WAY = 5;

    case DELIVERED = 6;

    case DELAY = 7;

    case NO_ANSWER = 8;

    case RETURN = 9;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            ChangeableStatusEnum::CONFIRMED => 'Confirmed',
            ChangeableStatusEnum::PROCESSING => 'Processing',
            ChangeableStatusEnum::HOLD => 'Hold',
            ChangeableStatusEnum::WAITING => 'Waiting',
            ChangeableStatusEnum::SHIPPED => 'Shipped',
            ChangeableStatusEnum::ON_THE_WAY => 'On the way',
            ChangeableStatusEnum::DELIVERED => 'Delivered',
            ChangeableStatusEnum::DELAY => 'Delay',
            ChangeableStatusEnum::NO_ANSWER => 'No Answer',
            ChangeableStatusEnum::RETURN => 'Return',
        };
    }
}
