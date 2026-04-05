<?php

namespace App\Repository\Eloquent;
use App\Models\PromotionCountryRegion;
use App\Repository\PromotionCountryRegionRepositoryInterface;

final class PromotionCountryRegionRepository extends BaseRepository implements PromotionCountryRegionRepositoryInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct(PromotionCountryRegion $model)
    {
        parent::__construct($model);
    }

}
