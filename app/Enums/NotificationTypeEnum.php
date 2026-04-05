<?php

namespace App\Enums;

enum NotificationTypeEnum: int
{
    case WELCOME = 0;

    case HAPPY_BIRTHDAY = 1;

    case PERSONAL_INFORMATION_VERIFICATION_APPROVED = 2;

    case PERSONAL_INFORMATION_VERIFICATION_DECLINED = 3;

    case PRIORITY_PARTNER_VERIFICATION_APPROVED = 4;

    case PRIORITY_PARTNER_VERIFICATION_DECLINED = 5;

    case NEW_PARTNER_VIA_LINK = 6;

    case NEW_PARTNER_VIA_MENTOR = 7;

    case NEW_PARTNER_VIA_RETIRED_MENTOR = 8;

    case PARTNER_STATUS_RETIRED = 9;

    case RETIRED_STATUS_FOR_PARTNER = 10;

    case ACCOUNT_DETAILS_CHANGED = 11;

    case PRIORITY_PARTNER_STATUS = 12;

    case TOP_3 = 13;

    case NEW_PERIOD = 14;

    case CREDITING_FUNDS_TO_ALL_WALLETS = 15;

    case WRITE_OFF_FUNDS_FROM_ALL_WALLETS = 16;

    case WRITE_OFF_CU_GFT_FOR_ORDER_PAYMENT = 17;

    case CREATED_ORDER = 18;

    case CLIENT_CREATED_ORDER = 19;

    case COMBINED_ORDER = 20;

    case CHANGED_ORDER_STATUS = 21;

    case CHANGE_IN_ORDER = 22;

    case CONGRATULATIONS_FOR_RANK = 23;

    case CONGRATULATIONS_FOR_TOP_3_MENTORS = 24;

    case CONGRATULATIONS_FOR_NEW_DIRECTOR_IN_TEAM = 25;

    case BLOCKED_ACCOUNT = 26;

    case BLOCKED_CU_WALLET = 27;

    case NEW = 28;

    case PAY_FOR_DELIVERY = 29;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            NotificationTypeEnum::WELCOME => 'Welcome Notification',
            NotificationTypeEnum::HAPPY_BIRTHDAY => 'Happy Birthday Notification',
            NotificationTypeEnum::PERSONAL_INFORMATION_VERIFICATION_APPROVED => 'Personal Information Verification Notification (Approved)',
            NotificationTypeEnum::PERSONAL_INFORMATION_VERIFICATION_DECLINED => 'Personal Information Verification Notification (Declined)',
            NotificationTypeEnum::PRIORITY_PARTNER_VERIFICATION_APPROVED => 'Priority Partner Verification Notification (Approved)',
            NotificationTypeEnum::PRIORITY_PARTNER_VERIFICATION_DECLINED => 'Priority Partner Verification Notification (Declined)',
            NotificationTypeEnum::NEW_PARTNER_VIA_LINK => 'New Partner Notification (Via Link)',
            NotificationTypeEnum::NEW_PARTNER_VIA_MENTOR => 'New Partner Notification (Via Mentor)',
            NotificationTypeEnum::NEW_PARTNER_VIA_RETIRED_MENTOR => 'New Partner Notification (Via Retired Mentor)',
            NotificationTypeEnum::PARTNER_STATUS_RETIRED => 'Partner Status Notification (Retired)',
            NotificationTypeEnum::RETIRED_STATUS_FOR_PARTNER => 'Retired Status Notification (For Partner)',
            NotificationTypeEnum::ACCOUNT_DETAILS_CHANGED => 'Account Details Have Been Changed Notification',
            NotificationTypeEnum::PRIORITY_PARTNER_STATUS => 'Priority Partner Status Notification',
            NotificationTypeEnum::TOP_3 => 'Top 3 Notification',
            NotificationTypeEnum::NEW_PERIOD => 'New Period Notification',
            NotificationTypeEnum::CREDITING_FUNDS_TO_ALL_WALLETS => 'Crediting Funds To All Wallets Notification',
            NotificationTypeEnum::WRITE_OFF_FUNDS_FROM_ALL_WALLETS => 'Write-Off Of Funds From All Wallets Notification',
            NotificationTypeEnum::WRITE_OFF_CU_GFT_FOR_ORDER_PAYMENT => 'Write-Off Of CU & GFT For Payment Of The Order Notification',
            NotificationTypeEnum::CREATED_ORDER => 'Created Order Notification',
            NotificationTypeEnum::CLIENT_CREATED_ORDER => 'Client Created Order Notification',
            NotificationTypeEnum::COMBINED_ORDER => 'Combined Order Notification',
            NotificationTypeEnum::CHANGED_ORDER_STATUS => 'Changed Order Status Notification',
            NotificationTypeEnum::CHANGE_IN_ORDER => 'Change in the Order Notification',
            NotificationTypeEnum::CONGRATULATIONS_FOR_RANK => 'Congratulations For Rank Notification',
            NotificationTypeEnum::CONGRATULATIONS_FOR_TOP_3_MENTORS => 'Congratulations For Top 3 Mentors Notification',
            NotificationTypeEnum::CONGRATULATIONS_FOR_NEW_DIRECTOR_IN_TEAM => 'Congratulations For New DIRECTOR in your Team Notification',
            NotificationTypeEnum::BLOCKED_ACCOUNT => 'Blocked Account Notification',
            NotificationTypeEnum::BLOCKED_CU_WALLET => 'Blocked CU Wallet Notification',
            NotificationTypeEnum::NEW => 'New',
            NotificationTypeEnum::PAY_FOR_DELIVERY => 'Pay For Delivery Notification',
        };
    }

}
