<?php

namespace App\Enums;

enum BranchStockTypeEnum: int
{
    case MAIN = 1;

    case PICKUP = 2;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            BranchStockTypeEnum::MAIN => 'Main',
            BranchStockTypeEnum::PICKUP => 'Pickup',
        };
    }
}
