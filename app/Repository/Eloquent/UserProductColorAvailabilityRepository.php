<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\UserProductColorAvailability;
use App\Repository\UserProductColorAvailabilityRepositoryInterface;

final class UserProductColorAvailabilityRepository extends BaseRepository implements UserProductColorAvailabilityRepositoryInterface
{
    public function __construct(
        UserProductColorAvailability $model
    ) {
        parent::__construct($model);
    }

    public function refreshAvailabilityForUsers(): void
    {
        $this->model->query()->delete();
    }

    public function getAvailableQuantity($userId, $productColorId): ?object
    {
        return $this->model->query()
            ->where('user_id', $userId)
            ->where('product_color_id', $productColorId)
            ->first();
    }
}
