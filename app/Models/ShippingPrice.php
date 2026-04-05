<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class ShippingPrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'local_country_region_id',
        'price',
        'is_active',
    ];

    public function localRegion(): HasOne
    {
        return $this->hasOne(LocalCountryRegion::class, 'id', 'local_country_region_id');
    }
}
