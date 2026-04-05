<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest\ApprovedUpdateRequestRequest;
use App\Http\Requests\UpdateProfileRequest\RejectUpdateRequestRequest;
use App\Http\Requests\UpdateProfileRequest\UpdateByAdminRequest;
use App\Http\Requests\UpdateProfileRequest\UpdateProfileRequestRequest;
use App\Http\Requests\UpdateProfileRequest\UpdateProfileRequestRequests;
use App\Http\Resources\UpdateProfileRequest\RejectedFieldsResource;
use App\Http\Resources\UpdateProfileRequest\UpdateProfileRequestListResource;
use App\Http\Resources\UpdateProfileRequest\UpdateProfileRequestResource;
use App\Http\Resources\User\UserProfileResource;
use App\Services\UpdateProfileRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class UpdateProfileRequestController extends Controller
{
    public function __construct(
        private readonly UpdateProfileRequestService $updateProfileRequestService
    ) {}

    public function store(UpdateProfileRequestRequest $request): UpdateProfileRequestResource|JsonResponse
    {
        $updateRequest = $this->updateProfileRequestService->store($request->validated());

        if ($updateRequest) {
            return UpdateProfileRequestResource::make($updateRequest);
        }

        return $this->response400();
    }

    public function update(
        UpdateProfileRequestRequest $request,
        int $updateRequestId
    ): JsonResponse|UpdateProfileRequestResource {
        $updateRequest = $this->updateProfileRequestService->update($request->validated(), $updateRequestId);

        if ($updateRequest) {
            return UpdateProfileRequestResource::make($updateRequest);
        }

        return $this->response400();
    }

    public function index(UpdateProfileRequestRequests $requests): AnonymousResourceCollection|JsonResponse
    {
        $updateRequests = $this->updateProfileRequestService->getUpdateRequests($requests->validated());

        if ($updateRequests) {
            return UpdateProfileRequestListResource::collection($updateRequests);
        }

        return $this->response400();
    }

    public function show(int $requestId): array|JsonResponse
    {
        $updateRequest = $this->updateProfileRequestService->getUpdateRequest($requestId);

        if ($updateRequest) {
            $data['request'] = UpdateProfileRequestResource::make($updateRequest);
            $data['user'] = UserProfileResource::make($updateRequest->user);

            return $data;
        }

        return $this->response400();
    }

    public function getForUser(): UserProfileResource|JsonResponse|array
    {
        $data = $this->updateProfileRequestService->getForUser();

        if ($data) {
            if (! $data['have_update_request']) {
                $data['profile_info'] = UserProfileResource::make($data['profile_info']);

                return $data;
            }
            $data['profile_info'] = UpdateProfileRequestResource::make($data['profile_info']);
            if (isset($data['rejected_fields'])) {
                $data['rejected_fields'] = RejectedFieldsResource::collection($data['rejected_fields']);
            }

            return $data;
        }

        return $this->response400();
    }

    public function rejectRequest(RejectUpdateRequestRequest $request): JsonResponse
    {
        if ($this->updateProfileRequestService->rejectRequest($request->validated())) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function approveRequest(ApprovedUpdateRequestRequest $request): JsonResponse
    {
        if ($this->updateProfileRequestService->approveRequest($request->validated())) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function deleteRequest(UpdateByAdminRequest $request): JsonResponse
    {
        if ($this->updateProfileRequestService->deleteRequest($request->validated())) {
            return $this->response200();
        }

        return $this->response400();
    }
}
