<?php

namespace App\Enums;

enum StockOrderStatusEnum: int
{
    case NEW = 0;

    case COMPLETED = 1;

    case CANCELLED = 2;

    case RETURNED = 3;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            StockOrderStatusEnum::NEW => 'new',
            StockOrderStatusEnum::COMPLETED => 'completed',
            StockOrderStatusEnum::CANCELLED => 'cancelled',
            StockOrderStatusEnum::RETURNED => 'returned',
        };
    }
}
