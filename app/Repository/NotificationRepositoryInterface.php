<?php

declare(strict_types=1);

namespace App\Repository;

use App\Formatters\Interfaces\GetArchiveNotificationRequestFormatterInterface;
use Illuminate\Pagination\LengthAwarePaginator;

interface NotificationRepositoryInterface extends BaseRepositoryInterface
{
    public function getNotificationsForPartner(string $languageCode, int $userId): object;

    public function getArchiveNotifications(
        GetArchiveNotificationRequestFormatterInterface $formatedFilters,
        int $notificationTypeId,
    ): LengthAwarePaginator;

    public function updateNotificationStatus(int $userId): void;
}
