<?php

namespace App\Services;

use App\Repository\Eloquent\ForgotPasswordRepository;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class ForgotPasswordService
{
    public function __construct(
        private readonly ForgotPasswordRepository $forgotPasswordRepository
    ) {}

    public function forgotPassword(array $validatedUserEmail): array
    {
        $data['status'] = ResponseAlias::HTTP_BAD_REQUEST;
        try {
            $resetToken = null;
            $status = Password::sendResetLink(
                ['email' => $validatedUserEmail['email']],
                function ($user, $token) use (&$resetToken) {
                    $user->sendPasswordResetNotification($token);
                    $resetToken = $token;
                }
            );
            if ($status === Password::RESET_LINK_SENT) {
                $data['token'] = $resetToken;
                $data['status'] = ResponseAlias::HTTP_OK;
            }

            return $data;
        } catch (\Exception $e) {

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return $data;
        }
    }

    public function resetPassword(array $validatedData): array
    {
        $data['status'] = ResponseAlias::HTTP_BAD_REQUEST;
        $status = Password::reset(
            $validatedData,
            function ($user, $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                $user->tokens()->delete();
            }
        );
        if ($status === Password::PASSWORD_RESET) {
            $data['status'] = ResponseAlias::HTTP_OK;
        }

        return $data;
    }

    public function checkResetPasswordCode(mixed $validated): array
    {
        $data['status'] = ResponseAlias::HTTP_BAD_REQUEST;
        $code = $this->forgotPasswordRepository->getResetPasswordCode(
            $validated['email'],
            $validated['code'],
            config('auth.reset_password_code_expire_time')
        );
        if ($code) {
            $data['status'] = ResponseAlias::HTTP_OK;
        }

        return $data;
    }
}
