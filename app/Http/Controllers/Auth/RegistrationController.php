<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Registration\RegisterProRequest;
use App\Http\Requests\Registration\RegisterRoleRequest;
use App\Http\Requests\Registration\RegistrationByPartnerRequest;
use App\Http\Requests\Registration\RegistrationRequest;
use App\Http\Requests\Registration\VerifyEmailRequest;
use App\Http\Resources\Registration\UserRegistrationResource;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class RegistrationController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrationService,
    ) {
    }

    public function registration(RegistrationRequest $request): JsonResponse|UserRegistrationResource
    {
        $createdUser = $this->registrationService->registration($request->validated());

        if ($createdUser) {
            return UserRegistrationResource::make($createdUser);
        }

        return $this->response400();
    }

    public function registrationByPartner(RegistrationByPartnerRequest $request): UserRegistrationResource|JsonResponse
    {
        $createdUser = $this->registrationService->registrationByPartner($request->validated());

        if ($createdUser) {
            return UserRegistrationResource::make($createdUser);
        }

        return $this->response400();
    }

    public function registrationPro(RegisterProRequest $request): UserRegistrationResource|JsonResponse
    {
        $createdUser = $this->registrationService->registrationPro($request->validated());

        if ($createdUser) {
            return UserRegistrationResource::make($createdUser);
        }

        return $this->response400();
    }

    public function verifyEmail(VerifyEmailRequest $request): JsonResponse
    {
        $statusCode = $this->registrationService->verifyEmail($request->validated());

        if ($statusCode === ResponseAlias::HTTP_OK) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function registerRole(RegisterRoleRequest $request): UserRegistrationResource|JsonResponse
    {
        $createdUser = $this->registrationService->registrationRole($request->validated());

        if ($createdUser) {
            return UserRegistrationResource::make($createdUser);
        }

        return $this->response400();
    }
}
