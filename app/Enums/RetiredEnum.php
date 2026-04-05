<?php

declare(strict_types=1);

namespace App\Enums;

enum RetiredEnum: int
{
    case ACTIVE = 0;
    case READY_TO_RETIRED = 2;
    case INACTIVE_PERIODS_CNT = 3;
    case RETIRED_PERIODS_IF_NOT_ACTIVE_CNT = 6;
    case RETIRED_PERIODS_IF_EXIST_ACTIVE_CNT = 12;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            RetiredEnum::ACTIVE => 'Active',
            RetiredEnum::READY_TO_RETIRED => 'Ready to Retired',
            RetiredEnum::INACTIVE_PERIODS_CNT => 'Ready to Retired periods cnt',
            RetiredEnum::RETIRED_PERIODS_IF_NOT_ACTIVE_CNT => 'Retired periods cnt if not any active period.',
            RetiredEnum::RETIRED_PERIODS_IF_EXIST_ACTIVE_CNT => 'Retired periods cnt if exist active period.',
        };
    }
}
