<?php

namespace App\Enums;

enum ReturnProductOrderStatusEnum: int
{
    case NEW = 0;

    case CANCELLED = 1;

    case COMPLETED_GENERAL = 2;

    case COMPLETED_DEFECT = 3;

    case COMPLETED_SERVICE = 4;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            ReturnProductOrderStatusEnum::NEW => 'New',
            ReturnProductOrderStatusEnum::CANCELLED => 'Cancelled',
            ReturnProductOrderStatusEnum::COMPLETED_GENERAL => 'Completed General',
            ReturnProductOrderStatusEnum::COMPLETED_SERVICE => 'Completed Service',
            ReturnProductOrderStatusEnum::COMPLETED_DEFECT => 'Completed Defected',
        };
    }
}
