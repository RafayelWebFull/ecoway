<?php

declare(strict_types=1);

namespace App\Repository;

interface BannerRepositoryInterface extends BaseRepositoryInterface
{
    public function getBanner(): object;

    public function getBannerCountByType(int $type): int;
}
