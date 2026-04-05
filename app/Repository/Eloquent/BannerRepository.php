<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\Banner;
use App\Repository\BannerRepositoryInterface;

final class BannerRepository extends BaseRepository implements BannerRepositoryInterface
{
    public function __construct(
        Banner $model
    ) {
        parent::__construct($model);
    }

    public function getBanner(): object
    {
        return $this->model->with('file')->orderBy('priority_status', 'ASC')->get();
    }

    public function getBannerCountByType(int $type): int
    {
        return $this->model->where('type', $type)->count();
    }
}
