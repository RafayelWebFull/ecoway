<?php

namespace App\Repository;

interface LocalCountryRepositoryInterface extends BaseRepositoryInterface
{

    public function updateCurrencies(object $localCountry, array $currency): void;

    public function getLocalCountries(): object;
}
