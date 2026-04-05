<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use MongoDB\Laravel\Relations\BelongsToMany;

final class LocalCountryRegion extends Model
{
    use HasFactory;

    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'local_country_id',
        'name',
        'code',
    ];

    public function country(): HasOne
    {
        return $this->hasOne(LocalCountry::class, 'id', 'local_country_id');
    }

    public function promotions(): BelongsToMany
    {
        return $this->belongsToMany(
            Promotion::class,
            'promotion_country_regions',
            'region_id',
            'promotion_id'
        )->withPivot('country_id')->withTimestamps();
    }
}
