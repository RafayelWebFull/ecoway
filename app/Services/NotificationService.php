<?php

namespace App\Services;

use App\Enums\NewNotificationTypeEnum;
use App\Enums\NotificationTypeEnum;
use App\Enums\RoleEnum;
use App\Formatters\Interfaces\CreateNewNotificationRequestFormatterInterface;
use App\Formatters\Interfaces\GetArchiveNotificationRequestFormatterInterface;
use App\Jobs\CreateNewNotificationJob;
use App\Repository\LanguageRepositoryInterface;
use App\Repository\NotificationRepositoryInterface;
use App\Repository\NotificationTypeRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class NotificationService
{
    public function __construct(
        private NotificationRepositoryInterface $notificationRepository,
        private NotificationTypeRepositoryInterface $notificationTypeRepository,
        private UserRepositoryInterface $userRepository,
        private LanguageRepositoryInterface $languageRepository,
        private CreateNewNotificationRequestFormatterInterface $createNewNotificationRequestFormatter,
        private GetArchiveNotificationRequestFormatterInterface $getArchiveNotificationRequestFormatter,
        private AccountActivityService $accountActivityService,
    ) {}

    public function createNotification(object $user, int $notificationType): void
    {
        $adminId = $this->userRepository->firstWhere(['ssid' => config('transactionInfo.user_ssid')])->id;
        $notificationType = $this->notificationTypeRepository->getNotificationTypeByType($notificationType);
        if (!$notificationType) {
            return;
        }
        $notification = $user->notifications()->create([
            'notification_type_id' => $notificationType->id,
            'sender_id' => $adminId,
        ]);
        foreach ($notificationType->translations as $translation) {
            $personalizedTranslation = str_replace('{name}', $user->name, $translation->translation);
            $notification->translations()->create([
                'language_id' => $translation->language_id,
                'translation' => $personalizedTranslation,
            ]);
        }
    }

    public function createBirthdayNotification(): void
    {
        $birthdayUsers = $this->userRepository->birthdayUsers();
        foreach ($birthdayUsers as $user) {
            $this->createNotification($user, NotificationTypeEnum::HAPPY_BIRTHDAY->value);
        }
    }

    public function getNotificationsForPartner(array $filters): object|false
    {
        try {
            $languageCode = $filters['language_code'];
            $userId = auth()->id();

            return $this->notificationRepository->getNotificationsForPartner($languageCode, $userId);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function createNewNotification(array $filters): bool
    {
        try {
            $user = auth()->user();
            $formatedFilters = ($this->createNewNotificationRequestFormatter)($filters);
            Log::info('Dispatching job to notifications queue', ['filters' => $formatedFilters]);
            dispatch(new CreateNewNotificationJob($formatedFilters, $user))->onQueue('notifications');

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function createNewNotificationForPartner(CreateNewNotificationRequestFormatterInterface $formatedFilters, object $sender): void
    {
        try {
            $users = $this->userRepository->getUsersForNewNotification($formatedFilters, $sender->id);
            $notificationTexts = $formatedFilters->getNotificationTexts();
            $notificationReceiverTypes = $this->getNotificationReceiverTypes($formatedFilters);

            if ($users) {
                $notificationType = $this->notificationTypeRepository->getNotificationTypeByType(NotificationTypeEnum::NEW->value);
                foreach ($users as $user) {
                    $notification = $user->notifications()->create([
                        'notification_type_id' => $notificationType->id,
                        'sender_id' => $sender->id,
                    ]);

                    foreach ($notificationTexts as $lang => $translation) {
                        $languageId = $this->languageRepository->firstWhere(['locale' => $lang])->id;
                        $notification->translations()->create([
                            'language_id' => $languageId,
                            'translation' => $translation['text'],
                        ]);
                    }
                    foreach ($notificationReceiverTypes as $receiverType) {
                        $notification->notificationReceivers()->create([
                            'receiver_type' => $receiverType,
                        ]);
                    }
                    Log::info('New notification created', ['partner' => $user->id, 'notificationTexts' => $notificationTexts['en']['text']]);
                }
                $this->accountActivityService->createNotificationActivity($sender, $notificationTexts['en']['text'], $notificationReceiverTypes);
            }
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function createNewPeriodNotification(): void
    {
        try {
            $users = $this->userRepository->all();
            foreach ($users as $user) {
                $this->createNotification($user, NotificationTypeEnum::NEW_PERIOD->value);
            }
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function getArchiveNotifications(array $filters): false|LengthAwarePaginator
    {
        try {
            $notificationType = $this->notificationTypeRepository->getNotificationTypeByType(NotificationTypeEnum::NEW->value);
            $formatedFilters = ($this->getArchiveNotificationRequestFormatter)($filters);

            return $this->notificationRepository->getArchiveNotifications($formatedFilters, $notificationType->id);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function getNotificationReceiverTypes(CreateNewNotificationRequestFormatterInterface $formattedFilters): array
    {
        $types = [];

        if ($formattedFilters->getIsActive() === true) {
            $types[] = NewNotificationTypeEnum::ACTIVE->value;
        }

        if ($formattedFilters->getIsInactive() === true) {
            $types[] = NewNotificationTypeEnum::INACTIVE->value;
        }

        if ($formattedFilters->getIsPriority() === true) {
            $types[] = NewNotificationTypeEnum::PRIORITY_PARTNER->value;
        }

        if (! empty($formattedFilters->getRoles())) {
            $types[] = NewNotificationTypeEnum::ROLE_ACCOUNT->value;
        }

        if (! empty($formattedFilters->getRegions())) {
            $types[] = NewNotificationTypeEnum::REGIONS->value;
        }

        if (! empty($formattedFilters->getRanks())) {
            $types[] = NewNotificationTypeEnum::RANKED_PARTNER->value;
        }

        if (empty($types)) {
            $types[] = NewNotificationTypeEnum::ALL->value;
        }

        return $types;
    }

    public function updateNotificationStatus(): bool
    {
        try {
            DB::beginTransaction();
            $this->notificationRepository->updateNotificationStatus(auth()->id());
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function createClientOrderNotification(int $notificationType): void
    {
        $roles = [
            RoleEnum::SUPER_ADMIN->label(),
            RoleEnum::SUPPORT_MANAGER_ACCOUNT->label(),
            RoleEnum::SUPPORT_ACCOUNT->label(),
            RoleEnum::WAREHOUSE_MANAGER->label(),
            RoleEnum::SUPPORT_DELIVERY_ACCOUNT->label(),
        ];

        $roleUsers = $this->userRepository->getUsersByRoles($roles);

        foreach ($roleUsers as $user) {
            $this->createNotification($user, $notificationType);
        }
    }

}
