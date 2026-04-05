<?php

namespace App\Enums;

enum ChangeOrderStatusAccessRoleEnum: int
{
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
            ChangeOrderStatusAccessRoleEnum::SUPER_ADMIN => 'super-admin',
            ChangeOrderStatusAccessRoleEnum::DELIVERY_ACCOUNT => 'delivery-account',
            ChangeOrderStatusAccessRoleEnum::SUPPORT_MANAGER_ACCOUNT => 'support-manager-account',
            ChangeOrderStatusAccessRoleEnum::SUPPORT_ACCOUNT => 'support-account',
            ChangeOrderStatusAccessRoleEnum::WAREHOUSE_MANAGER => 'warehouse-manager',
            ChangeOrderStatusAccessRoleEnum::SUPPORT_DELIVERY_ACCOUNT => 'support-delivery-account',
            ChangeOrderStatusAccessRoleEnum::BRANCH_ACCOUNT => 'branch-account',
        };
    }
}
