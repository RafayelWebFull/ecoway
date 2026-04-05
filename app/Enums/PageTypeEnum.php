<?php

namespace App\Enums;

enum PageTypeEnum: int
{
    case STORE = 0;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            PageTypeEnum::STORE => 'store',
        };
    }
}
