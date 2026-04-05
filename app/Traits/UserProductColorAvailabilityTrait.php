<?php

namespace App\Traits;

use App\Repository\UserProductColorAvailabilityRepositoryInterface;
use Illuminate\Support\Facades\Auth;

trait UserProductColorAvailabilityTrait
{
    public function getAvailableQuantity($productColorId): ?object
    {
        $userProductColorAvailabilityRepository = app(UserProductColorAvailabilityRepositoryInterface::class);
        $userId = Auth::guard('api')->id();

        if (! $userId) {
            return null;
        }

        return $userProductColorAvailabilityRepository->getAvailableQuantity($userId, $productColorId);
    }
}
