<?php

namespace App\Repository;

interface ShippingPriceRepositoryInterface extends BaseRepositoryInterface
{

    /**
     * @param array $data
     * @return object
     */
    public function getShippingAreas(array $data): object;
}
