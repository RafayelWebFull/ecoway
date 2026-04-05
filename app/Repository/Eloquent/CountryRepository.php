<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\Country;
use App\Repository\CountryRepositoryInterface;

final class CountryRepository extends BaseRepository implements CountryRepositoryInterface
{
    public function __construct(
        Country $model
    ) {
        parent::__construct($model);
    }

    public function getCountries(array $localCountryIds): object
    {
        return $this->model
            ->whereHas('currency')
            ->whereHas('regions')
            ->whereNotIn('code', $localCountryIds)
            ->get();
    }
}
