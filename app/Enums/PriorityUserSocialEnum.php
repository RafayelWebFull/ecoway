<?php

namespace App\Enums;

enum PriorityUserSocialEnum: int
{
    case FACEBOOK = 0;

    case INSTAGRAM = 1;

    case YOUTUBE = 2;

    case TELEGRAM = 3;

    case WHATSAPP = 4;

    case TIKTOK = 5;

    case TWITTER = 6;

    case OTHER = 7;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            PriorityUserSocialEnum::FACEBOOK => 'facebook',
            PriorityUserSocialEnum::INSTAGRAM => 'instagram',
            PriorityUserSocialEnum::YOUTUBE => 'youtube',
            PriorityUserSocialEnum::TELEGRAM => 'telegram',
            PriorityUserSocialEnum::WHATSAPP => 'whatsapp',
            PriorityUserSocialEnum::TIKTOK => 'tiktok',
            PriorityUserSocialEnum::TWITTER => 'twitter',
            PriorityUserSocialEnum::OTHER => 'other'
        };
    }
}
