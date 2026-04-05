<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AccountActivity\GetActivityRequest;
use App\Http\Resources\Admin\AccountActivity\GetActivityResource;
use App\Services\AccountActivityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class AccountActivityController extends Controller
{
    public function __construct(
        private readonly AccountActivityService $accountActivityService,
    ) {}

    public function getActivities(GetActivityRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $activities = $this->accountActivityService->getActivities($request->validated());

        if ($activities) {
            return GetActivityResource::collection($activities);
        }

        return $this->response400();
    }
}
