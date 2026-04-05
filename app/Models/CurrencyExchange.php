<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class CurrencyExchange extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'site_currency_id',
        'local_country_id',
        'rate',
    ];

    public function siteCurrency(): HasOne
    {
        return $this->hasOne(SiteCurrency::class, 'id', 'site_currency_id');
    }

    public function localCountry(): HasOne
    {
        return $this->hasOne(LocalCountry::class, 'id', 'local_country_id');
    }
}
