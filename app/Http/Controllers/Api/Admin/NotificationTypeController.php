<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NotificationType\GetNotificationTypeRequest;
use App\Http\Requests\Admin\NotificationType\UpdateNotificationTypeRequest;
use App\Http\Resources\Admin\NotificationType\NotificationTypeResource;
use App\Services\NotificationTypeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class NotificationTypeController extends Controller
{
    public function __construct(
        protected readonly NotificationTypeService $notificationTypeService
    ) {}

    public function index(GetNotificationTypeRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $notificationTypes = $this->notificationTypeService->getNotificationTypes($request->validated());

        if ($notificationTypes) {
            return NotificationTypeResource::collection($notificationTypes);
        }

        return $this->response400();
    }

    public function show(int $notificationTypeId, GetNotificationTypeRequest $request): NotificationTypeResource|JsonResponse
    {
        $notificationType = $this->notificationTypeService->getSingleNotificationType($notificationTypeId, $request->validated());

        if ($notificationType) {
            return NotificationTypeResource::make($notificationType);
        }

        return $this->response400();
    }

    public function update(UpdateNotificationTypeRequest $request, int $notificationTypeId): NotificationTypeResource|JsonResponse
    {
        $notificationType = $this->notificationTypeService->update($request->validated(), $notificationTypeId);

        if ($notificationType) {
            return NotificationTypeResource::make($notificationType);
        }

        return $this->response400();
    }
}
