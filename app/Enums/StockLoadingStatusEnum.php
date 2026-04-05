<?php

namespace App\Enums;

enum StockLoadingStatusEnum: int
{
    case UNLOAD = 0;

    case LOAD = 1;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            StockLoadingStatusEnum::UNLOAD => 'unload',
            StockLoadingStatusEnum::LOAD => 'load',
        };
    }
}
