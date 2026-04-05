<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\CountryRegion;
use App\Repository\CountryRegionRepositoryInterface;

final class CountryRegionRepository
    extends BaseRepository
    implements CountryRegionRepositoryInterface
{
    public function __construct(
        CountryRegion $model
    )
    {
        parent::__construct($model);
    }
}
