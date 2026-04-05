<?php

namespace App\Enums;

enum BannerTypeEnum: int
{
    case DESKTOP = 0;

    case TABLET = 1;

    case MOBILE = 2;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            BannerTypeEnum::DESKTOP => 'desktop',
            BannerTypeEnum::TABLET => 'tablet',
            BannerTypeEnum::MOBILE => 'mobile',
        };
    }
}
