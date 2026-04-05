<?php

namespace App\Enums;

enum StockTypeEnum: int
{
    case GENERAL = 0;

    case STORE = 1;

    case BRANCH = 2;

    case RETURN = 3;

    case DEFECT = 4;

    case SERVICE = 5;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            StockTypeEnum::GENERAL => 'general',
            StockTypeEnum::BRANCH => 'branch',
            StockTypeEnum::STORE => 'store',
            StockTypeEnum::RETURN => 'return',
            StockTypeEnum::DEFECT => 'defect',
            StockTypeEnum::SERVICE => 'service',
        };
    }
}
