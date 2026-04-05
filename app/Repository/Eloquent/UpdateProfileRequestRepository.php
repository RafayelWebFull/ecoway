<?php

namespace App\Repository\Eloquent;

use App\Enums\UpdateProfileStatusEnum;
use App\Formatters\UpdateProfileRequestFormatter;
use App\Models\UpdateProfileRequest;
use App\Repository\UpdateProfileRequestRepositoryInterface;

final class UpdateProfileRequestRepository extends BaseRepository implements UpdateProfileRequestRepositoryInterface
{
    public function __construct(
        UpdateProfileRequest $model
    ) {
        parent::__construct($model);
    }

    public function getUpdateRequests(UpdateProfileRequestFormatter $formatedFilters): object
    {
        return $this->model
            ->where('status', UpdateProfileStatusEnum::PENDING->value)
            ->orderByDesc('created_at')
            ->paginate($formatedFilters->getPerPage() ?: config('paginationCounts.defaultLimit'));
    }
}
