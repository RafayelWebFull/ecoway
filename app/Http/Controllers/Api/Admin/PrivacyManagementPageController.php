<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PrivacyManagement\PrivacyManagementPageRequest;
use App\Http\Requests\Admin\PrivacyManagement\UpdatePrivacyManagementPageRequest;
use App\Http\Resources\Admin\PrivacyManagement\PrivacyManagementPageResource;
use App\Services\PrivacyManagementPageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class PrivacyManagementPageController extends Controller
{
    public function __construct(
        private readonly PrivacyManagementPageService $privacyManagementPageService,
    ) {}

    public function index(PrivacyManagementPageRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $pages = $this->privacyManagementPageService->getPages($request->validated());

        if ($pages) {
            return PrivacyManagementPageResource::collection($pages);
        }

        return $this->response400();
    }

    public function update(UpdatePrivacyManagementPageRequest $request): JsonResponse
    {
        $isUpdated = $this->privacyManagementPageService->update($request->validated());

        if ($isUpdated) {
            return $this->response200();
        }

        return $this->response400();
    }
}
