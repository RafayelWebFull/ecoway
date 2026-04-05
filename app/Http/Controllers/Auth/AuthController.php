<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;

final class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    public function logout(): JsonResponse
    {
        $logoutStatus = $this->authService->logout();
        if ($logoutStatus) {
            return $this->response200();
        }
        return $this->response400();
    }
}
