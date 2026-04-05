<?php

namespace App\Enums;

enum NewNotificationTypeEnum: int
{
    case RANKED_PARTNER = 0;

    case ROLE_ACCOUNT = 1;

    case PRIORITY_PARTNER = 2;

    case ACTIVE = 3;

    case INACTIVE = 4;

    case REGIONS = 5;

    case ALL = 6;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            NewNotificationTypeEnum::RANKED_PARTNER => 'Ranked Partners',
            NewNotificationTypeEnum::ROLE_ACCOUNT => 'Role Accounts',
            NewNotificationTypeEnum::PRIORITY_PARTNER => 'Priority Partners',
            NewNotificationTypeEnum::ACTIVE => 'Active',
            NewNotificationTypeEnum::INACTIVE => 'Inactive',
            NewNotificationTypeEnum::REGIONS => 'Regions',
            NewNotificationTypeEnum::ALL => 'All',
        };
    }
}
