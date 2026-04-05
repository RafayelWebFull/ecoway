<?php

namespace Database\Seeders;

use App\Enums\NotificationTypeEnum;
use App\Models\Language;
use App\Models\NotificationType;
use Illuminate\Database\Seeder;

final class NotificationTypeSeeder extends Seeder
{
    public const NOTIFICATION_TYPE_TEXT = [
        NotificationTypeEnum::WELCOME->value => 'Hi {name}, Welcome to Our Web Shop!',
        NotificationTypeEnum::HAPPY_BIRTHDAY->value => 'Happy Birthday, {name}! Wishing you a fantastic year ahead!',
        NotificationTypeEnum::PERSONAL_INFORMATION_VERIFICATION_APPROVED->value => 'Hi {name}, Your personal information has been successfully verified.',
        NotificationTypeEnum::PERSONAL_INFORMATION_VERIFICATION_DECLINED->value => 'Hi {name}, Unfortunately, your personal information verification has been declined. Please check and update your details.',
        NotificationTypeEnum::PRIORITY_PARTNER_VERIFICATION_APPROVED->value => 'Hi {name}, Congratulations! You have been approved as a Priority Partner.',
        NotificationTypeEnum::PRIORITY_PARTNER_VERIFICATION_DECLINED->value => 'Hi {name}, Unfortunately, your application for Priority Partner status has been declined.',
        NotificationTypeEnum::NEW_PARTNER_VIA_LINK->value => 'Hi {name}, A new partner has joined your team via your referral link.',
        NotificationTypeEnum::NEW_PARTNER_VIA_MENTOR->value => 'Hi {name}, A new partner has joined your team under your mentorship.',
        NotificationTypeEnum::NEW_PARTNER_VIA_RETIRED_MENTOR->value => 'Hi {name}, A new partner has joined your team under the mentorship of a retired mentor.',
        NotificationTypeEnum::PARTNER_STATUS_RETIRED->value => 'Hi {name}, Your partner status has been updated to retired.',
        NotificationTypeEnum::RETIRED_STATUS_FOR_PARTNER->value => 'Hi {name}, One of your partners has been updated to retired status.',
        NotificationTypeEnum::ACCOUNT_DETAILS_CHANGED->value => 'Hi {name}, Your account details have been successfully updated.',
        NotificationTypeEnum::PRIORITY_PARTNER_STATUS->value => 'Hi {name}, You have achieved Priority Partner status. Congratulations!',
        NotificationTypeEnum::TOP_3->value => 'Hi {name}, You are now in the Top 3! Keep up the great work!',
        NotificationTypeEnum::NEW_PERIOD->value => 'Hi {name}, A new period has started. Let’s achieve great things!',
        NotificationTypeEnum::CREDITING_FUNDS_TO_ALL_WALLETS->value => 'Hi {name}, Funds have been credited to all wallets.',
        NotificationTypeEnum::WRITE_OFF_FUNDS_FROM_ALL_WALLETS->value => 'Hi {name}, Funds have been written off from all wallets.',
        NotificationTypeEnum::WRITE_OFF_CU_GFT_FOR_ORDER_PAYMENT->value => 'Hi {name}, CU & GFT have been written off for the payment of your order.',
        NotificationTypeEnum::CREATED_ORDER->value => 'Hi {name}, Your order has been successfully created.',
        NotificationTypeEnum::CLIENT_CREATED_ORDER->value => 'Hi {name}, A client has created an order. Please review and process it.',
        NotificationTypeEnum::COMBINED_ORDER->value => 'Hi {name}, Your order has been combined with others for processing.',
        NotificationTypeEnum::CHANGED_ORDER_STATUS->value => 'Hi {name}, The status of your order has been updated.',
        NotificationTypeEnum::CHANGE_IN_ORDER->value => 'Hi {name}, There has been a change in your order. Please review the details.',
        NotificationTypeEnum::CONGRATULATIONS_FOR_RANK->value => 'Hi {name}, Congratulations on achieving a new rank!',
        NotificationTypeEnum::CONGRATULATIONS_FOR_TOP_3_MENTORS->value => 'Hi {name}, Congratulations! You are one of the Top 3 Mentors!',
        NotificationTypeEnum::CONGRATULATIONS_FOR_NEW_DIRECTOR_IN_TEAM->value => 'Hi {name}, Congratulations on having a new DIRECTOR in your team!',
        NotificationTypeEnum::BLOCKED_ACCOUNT->value => 'Hi {name}, Your account has been blocked. Please contact support for assistance.',
        NotificationTypeEnum::BLOCKED_CU_WALLET->value => 'Hi {name}, Your CU Wallet has been blocked. Please contact support for assistance.',
        NotificationTypeEnum::NEW->value => 'New',
        NotificationTypeEnum::PAY_FOR_DELIVERY->value => 'Dear {name}! Your shipping fee has been paid by the company!',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $languageId = Language::query()->where('locale', 'en')->first()->id;

        foreach (NotificationTypeEnum::cases() as $notificationType) {
            $notificationTypeModel = NotificationType::query()->updateOrCreate(
                ['type' => $notificationType->value],
                ['type' => $notificationType->value]
            );

            $notificationTypeModel->translations()->updateOrCreate([
                'language_id' => $languageId,
                'translation' => self::NOTIFICATION_TYPE_TEXT[$notificationType->value],
            ]);
        }
    }
}
