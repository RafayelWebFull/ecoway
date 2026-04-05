<?php

declare(strict_types=1);

namespace App\Repository;

interface NotificationTypeRepositoryInterface extends BaseRepositoryInterface
{
    public function getNotificationTypes(string $languageCode): object;

    public function getSingleNotificationType(int $notificationTypeId, string $languageCode): object;

    public function getNotificationTypeByType(int $type): ?object;
}
