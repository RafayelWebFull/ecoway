<?php

namespace App\Repository\Eloquent;

use App\Models\LocalCountry;
use App\Repository\LocalCountryRepositoryInterface;

final class LocalCountryRepository extends BaseRepository implements LocalCountryRepositoryInterface
{
    public function __construct(
        LocalCountry $model
    ) {
        parent::__construct($model);
    }

    public function updateCurrencies(object $localCountry, array $currency): void
    {
        $localCountry->currencyExchanges()
            ->updateOrCreate(
                ['site_currency_id' => $currency['site_currency_id']],
                ['rate' => $currency['rate']]
            );
    }

    public function getLocalCountries(): object
    {
        return $this->model
            ->with(['currencyExchanges'])
            ->withExists([
                'userSettings as is_deletable' => function ($query) {
                    $query->whereColumn('user_settings.local_country_id', 'local_countries.id');
                },
            ])
            ->get();
    }
}
