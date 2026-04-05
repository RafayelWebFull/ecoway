<?php

namespace App\Enums;

enum WalletTypeNameEnum: string
{
    case GENERAL = 'general';

    case BONUS = 'bonus';

    case TRAVEL = 'travel';

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            WalletTypeNameEnum::GENERAL, WalletTypeNameEnum::TRAVEL => 'CU',
            WalletTypeNameEnum::BONUS => 'GFT',
        };
    }
}
