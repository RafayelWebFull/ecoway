<?php

namespace App\Enums;

enum PriorityUserContactTypeEnum: int
{
    case SOCIAL_MEDIA = 0;

    case PHONE = 1;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            PriorityUserContactTypeEnum::SOCIAL_MEDIA => 'social_media',
            PriorityUserContactTypeEnum::PHONE => 'phone',
        };
    }
}
