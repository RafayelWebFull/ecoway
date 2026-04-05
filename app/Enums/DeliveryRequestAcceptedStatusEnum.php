<?php

namespace App\Enums;

enum DeliveryRequestAcceptedStatusEnum: int
{
    case PENDING = 0;

    case ACCEPTED = 1;

    case REJECTED = 2;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            DeliveryRequestAcceptedStatusEnum::PENDING => 'Pending',
            DeliveryRequestAcceptedStatusEnum::ACCEPTED => 'Accepted',
            DeliveryRequestAcceptedStatusEnum::REJECTED => 'Rejected',
        };
    }
}
