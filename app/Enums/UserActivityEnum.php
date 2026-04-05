<?php

namespace App\Enums;

enum UserActivityEnum: int
{
    case ACTIVE = 0;

    case INACTIVE = 1;

    case READY_TO_RETIRE = 2;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            UserActivityEnum::ACTIVE => 'Active',
            UserActivityEnum::INACTIVE => 'Inactive',
            UserActivityEnum::READY_TO_RETIRE => 'Ready to Retire',
        };
    }
}
