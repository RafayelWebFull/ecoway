<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ContactDetail\CreateContactDetailRequest;
use App\Http\Requests\Admin\ContactDetail\GetContactDetailRequest;
use App\Http\Resources\Admin\ContactDetail\ContactDetailResource;
use App\Services\ContactDetailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ContactDetailController extends Controller
{
    public function __construct(
        private readonly ContactDetailService $contactDetailService
    ) {}

    public function store(CreateContactDetailRequest $request): JsonResponse
    {
        $isCreated = $this->contactDetailService->store($request->validated());

        if ($isCreated) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function index(GetContactDetailRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $contacts = $this->contactDetailService->getContacts($request->validated());

        if ($contacts) {
            return ContactDetailResource::collection($contacts);
        }

        return $this->response400();
    }
}
