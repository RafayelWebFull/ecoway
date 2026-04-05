<?php

namespace App\Enums;

enum DeliveryOrderChangeableStatusEnum: int
{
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
            DeliveryOrderChangeableStatusEnum::SHIPPED => 'Shipped',
            DeliveryOrderChangeableStatusEnum::ON_THE_WAY => 'On the way',
            DeliveryOrderChangeableStatusEnum::DELIVERED => 'Delivered',
            DeliveryOrderChangeableStatusEnum::DELAY => 'Delay',
            DeliveryOrderChangeableStatusEnum::NO_ANSWER => 'No Answer',
            DeliveryOrderChangeableStatusEnum::RETURN => 'Return',
        };
    }
}
