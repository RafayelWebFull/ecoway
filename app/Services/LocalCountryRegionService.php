<?php

namespace App\Services;

use App\Repository\LocalCountryRegionRepositoryInterface;

final class LocalCountryRegionService
{
    public function __construct(
        private readonly LocalCountryRegionRepositoryInterface $localCountryRegionRepository
    ) {}

    public function getLocalCountryRegions(array $validatedData)
    {
        return $this->localCountryRegionRepository->findWhere(['local_country_id' => $validatedData['local_country_id']]);
    }
}
