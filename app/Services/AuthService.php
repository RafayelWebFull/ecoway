<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;
use Laravel\Passport\RefreshTokenRepository;

final class AuthService
{
    public function __construct(
        private readonly RefreshTokenRepository $refreshTokenRepository,
    ) {}

    public function logout(): bool
    {
        try {
            $user = auth()->user();

            // Revoke the user's current access token
            $accessToken = $user->token();
            $this->refreshTokenRepository->revokeRefreshTokensByAccessTokenId($accessToken->id);

            // Revoke the access token
            $accessToken->revoke();

            return true;
        } catch (Exception $e) {

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }

    }
}
