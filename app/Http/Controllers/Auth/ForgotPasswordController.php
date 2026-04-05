<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\ForgotPasswordRequest;
use App\Http\Requests\User\ResetPasswordCodeRequest;
use App\Http\Requests\User\ResetPasswordRequest;
use App\Services\ForgotPasswordService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class ForgotPasswordController extends Controller
{
    public function __construct(
        private readonly ForgotPasswordService $forgotPasswordService,
    ) {}

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $statusCode = $this->forgotPasswordService->forgotPassword($request->validated());
        if ($statusCode['status'] === ResponseAlias::HTTP_OK) {
            return response()->json($statusCode);
        }
        return $this->response400();
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $statusCode = $this->forgotPasswordService->resetPassword($request->validated());
        if ($statusCode['status'] === ResponseAlias::HTTP_OK) {
            return $this->response200();
        }
        return $this->response400();
    }

    public function checkResetPasswordCode(ResetPasswordCodeRequest $request): JsonResponse
    {

        $statusCode = $this->forgotPasswordService->checkResetPasswordCode($request->validated());
        if ($statusCode['status'] === ResponseAlias::HTTP_OK) {
            return $this->response200();
        }
        return $this->response400();
    }
}
