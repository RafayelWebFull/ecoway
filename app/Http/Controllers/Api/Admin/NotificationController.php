<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Notification\CreateNewNotificationRequest;
use App\Http\Requests\Admin\Notification\GerArchiveNotificationsRequest;
use App\Http\Requests\Admin\Notification\GetNotificationForPartnerRequest;
use App\Http\Resources\Admin\Notification\ArchiveNotificationResource;
use App\Http\Resources\Admin\Notification\GetNotificationForPartnerResource;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    public function getNotificationsForPartner(GetNotificationForPartnerRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $notifications = $this->notificationService->getNotificationsForPartner($request->validated());

        if ($notifications) {
            return GetNotificationForPartnerResource::collection($notifications);
        }

        return $this->response400();
    }

    public function createNewNotification(CreateNewNotificationRequest $request): JsonResponse
    {
        $newNotification = $this->notificationService->createNewNotification($request->validated());

        if ($newNotification) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getArchiveNotifications(GerArchiveNotificationsRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $archiveNotifications = $this->notificationService->getArchiveNotifications($request->validated());

        if ($archiveNotifications) {
            return ArchiveNotificationResource::collection($archiveNotifications);
        }

        return $this->response400();
    }

    public function updateNotificationStatus(): JsonResponse
    {
        $isUpdated = $this->notificationService->updateNotificationStatus();

        if ($isUpdated) {
            return $this->response200();
        }

        return $this->response400();
    }
}
