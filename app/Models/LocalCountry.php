<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class LocalCountry extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'name',
        'code',
        'currency_code',
        'lang_name',
        'lang_code',
        'flag',
    ];

    public function localRegions(): HasMany
    {
        return $this->hasMany(LocalCountryRegion::class, 'local_country_id', 'id');
    }

    public function currencyExchanges(): HasMany
    {
        return $this->hasMany(CurrencyExchange::class, 'local_country_id', 'id');
    }

    public function userSettings(): HasMany
    {
        return $this->hasMany(UserSettings::class, 'local_country_id', 'id');
    }
}
