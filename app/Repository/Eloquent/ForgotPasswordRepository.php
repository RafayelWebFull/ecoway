<?php

namespace App\Repository\Eloquent;

use App\Models\PasswordResetCode;
use App\Repository\ForgotPasswordRepositoryInterface;
use Carbon\Carbon;

final class ForgotPasswordRepository extends BaseRepository implements ForgotPasswordRepositoryInterface
{
    public function __construct(
        PasswordResetCode $model
    ) {
        parent::__construct($model);
    }

    public function getResetPasswordCode(string $email, int $code, int $expiryTime)
    {
        return $this->model->where('email', $email)->where('code', $code)
            ->where('created_at', '>=', Carbon::now()->subSeconds($expiryTime))
            ->first();
    }

    public function isExistsCode(int $code)
    {
        return $this->model->where('code', $code)->exists();
    }
}
