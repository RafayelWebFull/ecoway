<?php

namespace App\Enums;

enum UserSourceEnum: int
{
    case VIA_LINK = 0;

    case VIA_MENTOR = 1;

    case READY_TO_RETIRED = 2;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            UserSourceEnum::VIA_LINK => 'Via Link',
            UserSourceEnum::VIA_MENTOR => 'Via Mentor',
            UserSourceEnum::READY_TO_RETIRED => 'Ready to Retired',
        };
    }
}
