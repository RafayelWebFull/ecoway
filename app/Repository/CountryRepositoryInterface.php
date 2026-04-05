<?php

declare(strict_types=1);

namespace App\Repository;

interface CountryRepositoryInterface extends BaseRepositoryInterface
{

    public function getCountries(array $localCountryIds): object;
}
