<?php

namespace App\Repository;

interface ForgotPasswordRepositoryInterface extends BaseRepositoryInterface
{
    public function getResetPasswordCode(string $email, int $code, int $expiryTime);

    public function isExistsCode(int $code);
}
