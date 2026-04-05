<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Formatters\Interfaces\GetArchiveNotificationRequestFormatterInterface;
use App\Models\Notification;
use App\Repository\NotificationRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

final class NotificationRepository extends BaseRepository implements NotificationRepositoryInterface
{
    public function __construct(Notification $model)
    {
        parent::__construct($model);
    }

    public function getNotificationsForPartner(string $languageCode, int $userId): object
    {
        return $this->model
            ->where('user_id', $userId)
            ->with([
                'translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
            ])
            ->limit(config('notification.dataLimit'))
            ->orderByDesc('created_at')
            ->get();
    }

    public function getArchiveNotifications(
        GetArchiveNotificationRequestFormatterInterface $formatedFilters,
        int $notificationTypeId
    ): LengthAwarePaginator {
        $languageCode = $formatedFilters->getLanguageCode();
        $perPage = $formatedFilters->getPerPage();

        return $this->model
            ->where('notification_type_id', $notificationTypeId)
            ->with([
                'translations' => function ($query) use ($languageCode) {
                    $query->when($languageCode, function ($query) use ($languageCode) {
                        $query->whereHas('language', function ($query) use ($languageCode) {
                            $query->where('locale', $languageCode);
                        });
                    });
                },
                'notificationReceivers' => function ($query) {
                    $query->pluck('receiver_type')->toArray();
                },
            ])
            ->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function updateNotificationStatus(int $userId): void
    {
        $this->model->where('user_id', $userId)->update(['is_read' => 1]);
    }
}
