<?php

namespace App\Enums;

enum WalletTypeEnum: int
{
    case GENERAL = 0;

    case BONUS = 1;

    case TRAVEL = 2;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            WalletTypeEnum::GENERAL => 'CU',
            WalletTypeEnum::BONUS => 'GFT',
            WalletTypeEnum::TRAVEL => 'TRAVEL CU',
        };
    }
}
