<?php

declare(strict_types=1);

namespace App\Repository;

interface UserProductColorAvailabilityRepositoryInterface extends BaseRepositoryInterface
{
    public function getAvailableQuantity($userId, $productColorId): ?object;
}
