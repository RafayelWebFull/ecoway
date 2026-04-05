<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\NotificationType;
use App\Repository\NotificationTypeRepositoryInterface;

final class NotificationTypeRepository extends BaseRepository implements NotificationTypeRepositoryInterface
{
    public function __construct(NotificationType $model)
    {
        parent::__construct($model);
    }

    public function getNotificationTypes(string $languageCode): object
    {
        return $this->model
            ->with([
                'translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
            ])
            ->get();
    }

    public function getSingleNotificationType(int $notificationTypeId, string $languageCode): object
    {
        return $this->model
            ->where('id', $notificationTypeId)
            ->with([
                'translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
            ])
            ->first();
    }

    public function getNotificationTypeByType(int $type): ?object
    {
        return $this->model
            ->where('type', $type)
            ->where('is_active', true)
            ->with(['translations'])
            ->first();
    }
}
