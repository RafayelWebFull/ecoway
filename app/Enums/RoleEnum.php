<?php

declare(strict_types=1);

namespace App\Enums;

enum RoleEnum: int
{
    case NONE = 0;
    case SUPER_ADMIN = 1;
    case SUPPORT_MANAGER_ACCOUNT = 2;
    case SUPPORT_ACCOUNT = 3;
    case WAREHOUSE_MANAGER = 4;
    case SUPPORT_DELIVERY_ACCOUNT = 5;

    case DELIVERY_ACCOUNT = 6;

    case BRANCH_ACCOUNT = 7;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            RoleEnum::NONE => 'No-role',
            RoleEnum::SUPER_ADMIN => 'super-admin',
            RoleEnum::SUPPORT_MANAGER_ACCOUNT => 'support-manager-account',
            RoleEnum::SUPPORT_ACCOUNT => 'support-account',
            RoleEnum::WAREHOUSE_MANAGER => 'warehouse-manager',
            RoleEnum::SUPPORT_DELIVERY_ACCOUNT => 'support-delivery-account',
            RoleEnum::DELIVERY_ACCOUNT => 'delivery-account',
            RoleEnum::BRANCH_ACCOUNT => 'branch-account',
        };
    }
}
