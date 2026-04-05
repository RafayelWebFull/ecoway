<?php

declare(strict_types=1);

namespace App\Repository;

use Illuminate\Database\Eloquent\Collection;

interface WalletRepositoryInterface extends BaseRepositoryInterface
{
    public function generatePinCode(): int;

    public function getWalletsWithUser(): Collection;
}
