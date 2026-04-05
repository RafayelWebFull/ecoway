<?php

namespace App\Enums;

enum PromotionAccessEnum: int
{
    case ALL = 0;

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

    case ALL_RANKS  = 16;

    case PRIORITY_USER_ID = 17;

    case FIRST_ACTIVATION_USER_ID = 18;

    case ACTIVATED_USER_ID = 19;


    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            PromotionAccessEnum::ALL => 'ALL',
            PromotionAccessEnum::MANAGER1_ID => 'Manager 1',
            PromotionAccessEnum::MANAGER2_ID => 'Manager 2',
            PromotionAccessEnum::MANAGER3_ID => 'Manager 3',
            PromotionAccessEnum::DIRECTOR_ID => 'Director',
            PromotionAccessEnum::DIRECTOR1_ID => 'Director 1',
            PromotionAccessEnum::DIRECTOR2_ID => 'Director 2',
            PromotionAccessEnum::DIRECTOR3_ID => 'Director 3',
            PromotionAccessEnum::LEADER_ID => 'Leader',
            PromotionAccessEnum::LEADER1_ID => 'Leader 1',
            PromotionAccessEnum::LEADER2_ID => 'Leader 2',
            PromotionAccessEnum::LEADER3_ID => 'Leader 3',
            PromotionAccessEnum::ELITE_LEADER_ID => 'Elite Leader',
            PromotionAccessEnum::ELITE_LEADER1_ID => 'Elite Leader 1',
            PromotionAccessEnum::ELITE_LEADER2_ID => 'Elite Leader 2',
            PromotionAccessEnum::ELITE_LEADER3_ID => 'Elite Leader 3',
            PromotionAccessEnum::ALL_RANKS => 'All Ranks',
            PromotionAccessEnum::PRIORITY_USER_ID => 'Priority User',
            PromotionAccessEnum::FIRST_ACTIVATION_USER_ID => 'First Activation User',
            PromotionAccessEnum::ACTIVATED_USER_ID => 'Activated User',
        };
    }
}
