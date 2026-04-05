<?php

namespace App\Enums;

enum ExportedFileTypeEnum: int
{
    case USER = 0;

    case ORDER = 1;

    case USER_WALLET = 2;

    case GROUP_WITHDRAW = 3;

    case GROUP_TRANSFER = 4;

    case COMBINED_ORDER = 5;

    case GENERAL_STOCK_TRANSACTION = 6;

    case STOCK_ORDER = 7;

    case PERIOD = 8;

    case STATIC_TRANSLATIONS = 9;

    case BONUS_LIST = 10;

    case BRANCH_STOCK_BALANCE = 11;

    case STOCK_ANALYTICS = 12;

    case FINANCE_OPERATIONS = 13;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            ExportedFileTypeEnum::USER => 'User',
            ExportedFileTypeEnum::ORDER => 'Order',
            ExportedFileTypeEnum::USER_WALLET => 'User Wallet',
            ExportedFileTypeEnum::GROUP_WITHDRAW => 'Group Withdraw',
            ExportedFileTypeEnum::GROUP_TRANSFER => 'Group Transfer',
            ExportedFileTypeEnum::COMBINED_ORDER => 'Combined Order',
            ExportedFileTypeEnum::GENERAL_STOCK_TRANSACTION => 'General Stock Transaction',
            ExportedFileTypeEnum::STOCK_ORDER => 'Stock Order',
            ExportedFileTypeEnum::PERIOD => 'Period',
            ExportedFileTypeEnum::STATIC_TRANSLATIONS => 'Static Translations',
            ExportedFileTypeEnum::BONUS_LIST => 'Bonus List',
            ExportedFileTypeEnum::BRANCH_STOCK_BALANCE => 'Branch Stock Balance',
            ExportedFileTypeEnum::STOCK_ANALYTICS => 'Stock Analytics',
            ExportedFileTypeEnum::FINANCE_OPERATIONS => 'Finance Operations',
        };
    }
}
