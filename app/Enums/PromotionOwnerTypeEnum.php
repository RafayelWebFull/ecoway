<?php

namespace App\Enums;

enum PromotionOwnerTypeEnum: int
{
    case ALL = 1;

    case ONLINE_ONLY = 2;

    case SPECIFIC = 3;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            PromotionOwnerTypeEnum::ALL => 'All',
            PromotionOwnerTypeEnum::SPECIFIC => 'Specific',
            PromotionOwnerTypeEnum::ONLINE_ONLY => 'Online Only',
        };
    }
}
