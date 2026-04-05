<?php

namespace App\Enums;

enum CompletedOrderStatusEnum: int
{
    case DELIVERED = 6;

    case RETURN = 9;

    case CANCELED = 10;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            CompletedOrderStatusEnum::DELIVERED => 'Delivered',
            CompletedOrderStatusEnum::RETURN => 'Return',
            CompletedOrderStatusEnum::CANCELED => 'Canceled',
        };
    }
}
