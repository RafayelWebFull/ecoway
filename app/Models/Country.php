<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class Country extends Model
{
    use HasFactory;

    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'code',
        'lang_name',
        'lang_code',
        'flag'
    ];

    public function regions():HasMany
    {
        return $this->hasMany(CountryRegion::class, 'country_id', 'id');
    }

    public function currency():HasOne
    {
        return $this->hasOne(Currency::class, 'country_id', 'id');
    }
}
