<?php

namespace App\Repository\Eloquent;

use App\Models\LocalCountryRegion;
use App\Repository\LocalCountryRegionRepositoryInterface;

final class LocalCountryRegionRepository extends BaseRepository implements LocalCountryRegionRepositoryInterface
{
    public function __construct(
        LocalCountryRegion $model
    ) {
        parent::__construct($model);
    }

    public function getRegionsForShippingPrice(int $localCountryId, array $shippingAreasIds): object
    {
        return $this->model->where('local_country_id', $localCountryId)
            ->whereNotIn('id', $shippingAreasIds)
            ->get();
    }
}
