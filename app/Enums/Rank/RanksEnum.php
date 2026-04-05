<?php

namespace App\Enums\Rank;

enum RanksEnum: int
{
    case NULL_ID = 0;

    case MANAGER1_ID = 1;

    case MANAGER2_ID = 2;

    case MANAGER3_ID = 3;

    case DIRECTOR_ID = 4;

    case DIRECTOR1_ID = 5;

    case DIRECTOR2_ID = 6;

    case DIRECTOR3_ID = 7;

    case LEADER_ID = 8;

    case LEADER1_ID = 9;

    case LEADER2_ID = 10;

    case LEADER3_ID = 11;

    case ELITE_LEADER_ID = 12;

    case ELITE_LEADER1_ID = 13;

    case ELITE_LEADER2_ID = 14;

    case ELITE_LEADER3_ID = 15;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            RanksEnum::NULL_ID => 'No Rank',
            RanksEnum::MANAGER1_ID => 'Manager 1',
            RanksEnum::MANAGER2_ID => 'Manager 2',
            RanksEnum::MANAGER3_ID => 'Manager 3',
            RanksEnum::DIRECTOR_ID => 'Director',
            RanksEnum::DIRECTOR1_ID => 'Director 1',
            RanksEnum::DIRECTOR2_ID => 'Director 2',
            RanksEnum::DIRECTOR3_ID => 'Director 3',
            RanksEnum::LEADER_ID => 'Leader',
            RanksEnum::LEADER1_ID => 'Leader 1',
            RanksEnum::LEADER2_ID => 'Leader 2',
            RanksEnum::LEADER3_ID => 'Leader 3',
            RanksEnum::ELITE_LEADER_ID => 'Elite Leader',
            RanksEnum::ELITE_LEADER1_ID => 'Elite Leader 1',
            RanksEnum::ELITE_LEADER2_ID => 'Elite Leader 2',
            RanksEnum::ELITE_LEADER3_ID => 'Elite Leader 3',
        };
    }
}
