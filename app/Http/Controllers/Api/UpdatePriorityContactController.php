<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PriorityUserContact\ApproveContactRequestRequest;
use App\Http\Requests\PriorityUserContact\BlockUserPriorityRequest;
use App\Http\Requests\PriorityUserContact\CreateContactRequestRequest;
use App\Http\Requests\PriorityUserContact\RejectPriorityContactRequestRequest;
use App\Http\Requests\PriorityUserContact\SingleRequestRequest;
use App\Http\Requests\PriorityUserContact\UpdatePriorityContactByAdminRequest;
use App\Http\Requests\PriorityUserContact\UpdatePriorityContactRequestListRequest;
use App\Http\Requests\PriorityUserContact\UpdatePriorityContactRequestRequest;
use App\Http\Requests\User\GetPriorityContactRequest;
use App\Http\Resources\PriorityUserContact\PriorityContactRequestResource;
use App\Http\Resources\PriorityUserContact\UserWithPriorityContactResource;
use App\Http\Resources\UpdateProfileRequest\GetPriorityContactResource;
use App\Services\UpdatePriorityContactService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class UpdatePriorityContactController extends Controller
{
    public function __construct(
        private readonly UpdatePriorityContactService $updatePriorityContactService
    ) {}

    public function store(CreateContactRequestRequest $request): JsonResponse
    {
        $updateRequest = $this->updatePriorityContactService->store($request->validated());

        if ($updateRequest) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function index(UpdatePriorityContactRequestListRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $updateRequests = $this->updatePriorityContactService->getRequests($request->validated());

        if ($updateRequests) {
            return UserWithPriorityContactResource::collection($updateRequests);
        }

        return $this->response400();
    }

    public function singleRequest(SingleRequestRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $updateRequest = $this->updatePriorityContactService->getSingleRequest($request->validated());

        if ($updateRequest) {
            return PriorityContactRequestResource::collection($updateRequest);
        }

        return $this->response400();
    }

    public function approveContactRequest(ApproveContactRequestRequest $request): JsonResponse
    {
        $approveContactRequest = $this->updatePriorityContactService->approveContactRequest($request->validated());

        if ($approveContactRequest) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function update(UpdatePriorityContactRequestRequest $request): JsonResponse
    {
        $isUpdated = $this->updatePriorityContactService->updateContactRequest($request->validated());
        if ($isUpdated) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function updateByAdmin(UpdatePriorityContactByAdminRequest $request): JsonResponse
    {
        $isUpdated = $this->updatePriorityContactService->updateContactByAdmin($request->validated());
        if ($isUpdated) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function rejectContactRequest(RejectPriorityContactRequestRequest $request): JsonResponse
    {
        $isRejected = $this->updatePriorityContactService->rejectContactRequest($request->validated());

        if ($isRejected) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getForUser(): JsonResponse|array
    {
        $data = $this->updatePriorityContactService->getForUser();
        if ($data) {
            $data['priority_data'] = PriorityContactRequestResource::collection($data['priority_data']);

            return $data;
        }

        return $this->response400();
    }

    public function getUserPriorityContacts(
        GetPriorityContactRequest $request
    ): JsonResponse|AnonymousResourceCollection {
        $priorityContacts = $this->updatePriorityContactService->getUserPriorityContacts($request->validated());

        if ($priorityContacts) {
            return GetPriorityContactResource::collection($priorityContacts);
        }

        return $this->response400();
    }

    public function blockUserPriority(BlockUserPriorityRequest $request): JsonResponse
    {
        $blockUserPriorityStatus = $this->updatePriorityContactService->blockUserPriority($request->validated());

        if ($blockUserPriorityStatus) {
            return $this->response200();
        }

        return $this->response400();
    }
}
