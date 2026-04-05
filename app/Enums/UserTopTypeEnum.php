<?php

namespace App\Enums;

enum UserTopTypeEnum: int
{
    case HIGHEST_PGV = 0;

    case BEST_RECRUITER = 1;

    case BEST_MENTOR = 2;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            UserTopTypeEnum::HIGHEST_PGV => 'Highest PGV',
            UserTopTypeEnum::BEST_RECRUITER => 'Best Recruiter',
            UserTopTypeEnum::BEST_MENTOR => 'Best Mentor',
        };
    }
}
