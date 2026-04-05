<?php

declare(strict_types=1);

namespace App\Enums\Rank;

enum RankPGVEnum
{
    case M1;
    case M2;
    case M3;
    case D;
    case D1;
    case D2;
    case D3;
    case L;
    case L1;
    case L2;
    case L3;
    case EL;
    case EL1;
    case EL2;
    case EL3;

    public function value(): int
    {
        return self::getValue($this);
    }

    public static function getValue(self $value): int
    {
        return match ($value) {
            RankPGVEnum::M1 => 750,
            RankPGVEnum::M2, RankPGVEnum::D2 => 1500,
            RankPGVEnum::M3 => 2500,
            RankPGVEnum::D => 4000,
            RankPGVEnum::D1 => 2000,
            RankPGVEnum::D3,
            RankPGVEnum::L,
            RankPGVEnum::L1,
            RankPGVEnum::L2,
            RankPGVEnum::L3,
            RankPGVEnum::EL,
            RankPGVEnum::EL1,
            RankPGVEnum::EL2,
            RankPGVEnum::EL3 => 1000,
        };
    }
}
