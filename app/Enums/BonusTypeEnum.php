<?php

namespace App\Enums;

enum BonusTypeEnum: int
{
    case PERSONAL = 0;

    case GIFT = 1;

    case MENTOR = 2;

    case GROUP = 3;

    case DIRECTOR = 4;

    case TRAVEL = 5;

    case FAST_START = 6;

    case ELITE_LEADER = 7;

    case ELITE_LEADER_2 = 8;

    case ELITE_LEADER_3 = 9;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            BonusTypeEnum::PERSONAL => 'Personal Bonus',
            BonusTypeEnum::GIFT => 'Gift Bonus',
            BonusTypeEnum::MENTOR => 'Mentor Bonus',
            BonusTypeEnum::GROUP => 'Group Bonus',
            BonusTypeEnum::DIRECTOR => 'Director Bonus',
            BonusTypeEnum::TRAVEL => 'Travel Bonus',
            BonusTypeEnum::FAST_START => 'Fast Start Bonus',
            BonusTypeEnum::ELITE_LEADER => 'Elite Leader Bonus 1',
            BonusTypeEnum::ELITE_LEADER_2 => 'Elite Leader Bonus 2',
            BonusTypeEnum::ELITE_LEADER_3 => 'Elite Leader Bonus 3',
        };
    }
}
