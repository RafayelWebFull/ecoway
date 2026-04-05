<?php

namespace App\Enums;

enum OrderStatusEnum: int
{
    case CONFIRMED = 0;

    case PROCESSING = 1;

    case HOLD = 2;

    case WAITING = 3;

    case SHIPPED = 4;

    case ON_THE_WAY = 5;

    case DELIVERED = 6;

    case DELAY = 7;

    case NO_ANSWER = 8;

    case RETURN = 9;

    case CANCELED = 10;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            OrderStatusEnum::CONFIRMED => 'Confirmed',
            OrderStatusEnum::PROCESSING => 'Processing',
            OrderStatusEnum::HOLD => 'Hold',
            OrderStatusEnum::WAITING => 'Waiting',
            OrderStatusEnum::SHIPPED => 'Shipped',
            OrderStatusEnum::ON_THE_WAY => 'On the way',
            OrderStatusEnum::DELIVERED => 'Delivered',
            OrderStatusEnum::DELAY => 'Delay',
            OrderStatusEnum::NO_ANSWER => 'No Answer',
            OrderStatusEnum::RETURN => 'Return',
            OrderStatusEnum::CANCELED => 'Canceled',
        };
    }

    public function permissions(): array
    {
        return match ($this) {
            self::CONFIRMED => [
                RoleEnum::SUPER_ADMIN,
                RoleEnum::SUPPORT_MANAGER_ACCOUNT,
                RoleEnum::SUPPORT_ACCOUNT,
                RoleEnum::WAREHOUSE_MANAGER,
                RoleEnum::DELIVERY_ACCOUNT,
                RoleEnum::BRANCH_ACCOUNT,
                RoleEnum::SUPPORT_DELIVERY_ACCOUNT,
            ],
            self::PROCESSING, self::HOLD, self::WAITING, self::SHIPPED, self::CANCELED => [
                RoleEnum::SUPER_ADMIN,
                RoleEnum::SUPPORT_MANAGER_ACCOUNT,
                RoleEnum::SUPPORT_ACCOUNT,
                RoleEnum::WAREHOUSE_MANAGER,
                RoleEnum::SUPPORT_DELIVERY_ACCOUNT,
            ],
            self::ON_THE_WAY => [
                RoleEnum::SUPER_ADMIN,
                RoleEnum::SUPPORT_MANAGER_ACCOUNT,
                RoleEnum::WAREHOUSE_MANAGER,
                RoleEnum::DELIVERY_ACCOUNT,
            ],
            self::DELIVERED => [
                RoleEnum::SUPER_ADMIN,
                RoleEnum::SUPPORT_MANAGER_ACCOUNT,
                RoleEnum::SUPPORT_ACCOUNT,
                RoleEnum::WAREHOUSE_MANAGER,
                RoleEnum::SUPPORT_DELIVERY_ACCOUNT,
                RoleEnum::DELIVERY_ACCOUNT,
            ],
            self::DELAY, self::NO_ANSWER, self::RETURN => [
                RoleEnum::DELIVERY_ACCOUNT,
            ],
        };
    }
}
