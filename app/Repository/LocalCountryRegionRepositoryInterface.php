<?php

namespace App\Repository;

interface LocalCountryRegionRepositoryInterface extends BaseRepositoryInterface
{

    public function getRegionsForShippingPrice(int $localCountryId, array $shippingAreasIds): object;
}
