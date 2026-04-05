<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\LandingBanner;
use App\Repository\LandingBannerRepositoryInterface;

final class LandingBannerRepository extends BaseRepository implements LandingBannerRepositoryInterface
{
    public function __construct(
        LandingBanner $model
    ) {
        parent::__construct($model);
    }
}
