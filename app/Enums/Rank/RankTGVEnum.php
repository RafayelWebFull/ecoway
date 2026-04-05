<?php

declare(strict_types=1);

namespace App\Enums\Rank;

enum RankTGVEnum
{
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
            RankTGVEnum::L1 => 30000,
            RankTGVEnum::L2 => 60000,
            RankTGVEnum::L3 => 100000,
            RankTGVEnum::EL => 150000,
            RankTGVEnum::EL1 => 300000,
            RankTGVEnum::EL2 => 500000,
            RankTGVEnum::EL3 => 1000000,
        };
    }
}
