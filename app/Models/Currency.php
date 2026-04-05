<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class Currency extends Model
{
    use HasFactory;

    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'country_id',
        'name',
        'code',
        'symbol'
    ];

    public function country():HasOne
    {
        return $this->hasOne(Country::class, 'id', 'country_id');
    }

    public function rate():HasOne
    {
        return $this->hasOne(CurrencyExchange::class, 'currency_id', 'id');
    }
}
