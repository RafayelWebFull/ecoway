<?php

namespace App\Enums\Rank;

enum RankShortsEnum: int
{
    case NULL = RanksEnum::NULL_ID->value;

    case M1 = RanksEnum::MANAGER1_ID->value;

    case M2 = RanksEnum::MANAGER2_ID->value;

    case M3 = RanksEnum::MANAGER3_ID->value;

    case D = RanksEnum::DIRECTOR_ID->value;

    case D1 = RanksEnum::DIRECTOR1_ID->value;

    case D2 = RanksEnum::DIRECTOR2_ID->value;

    case D3 = RanksEnum::DIRECTOR3_ID->value;

    case L = RanksEnum::LEADER_ID->value;

    case L1 = RanksEnum::LEADER1_ID->value;

    case L2 = RanksEnum::LEADER2_ID->value;

    case L3 = RanksEnum::LEADER3_ID->value;

    case EL = RanksEnum::ELITE_LEADER_ID->value;

    case EL1 = RanksEnum::ELITE_LEADER1_ID->value;

    case EL2 = RanksEnum::ELITE_LEADER2_ID->value;

    case EL3 = RanksEnum::ELITE_LEADER3_ID->value;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            RankShortsEnum::NULL => 'null',
            RankShortsEnum::M1 => 'M1',
            RankShortsEnum::M2 => 'M2',
            RankShortsEnum::M3 => 'M3',
            RankShortsEnum::D => 'D',
            RankShortsEnum::D1 => 'D1',
            RankShortsEnum::D2 => 'D2',
            RankShortsEnum::D3 => 'D3',
            RankShortsEnum::L => 'L',
            RankShortsEnum::L1 => 'L1',
            RankShortsEnum::L2 => 'L2',
            RankShortsEnum::L3 => 'L3',
            RankShortsEnum::EL => 'EL',
            RankShortsEnum::EL1 => 'EL1',
            RankShortsEnum::EL2 => 'EL2',
            RankShortsEnum::EL3 => 'EL3',
        };
    }

    public static function getHigherDirectors(): array
    {
        $hdArray = [];
        foreach (self::cases() as $case) {
            if ($case->value >= self::D->value) {
                $hdArray[$case->name] = $case->value;
            }
        }

        return $hdArray;
    }
}
