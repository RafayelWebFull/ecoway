<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

final class OrderSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'local_country_id',
        'local_country_region_id',
        'name',
        'phone_number',
        'phone_number2',
        'street_name',
        'apartment',
        'floor',
        'description',
    ];

    public function order(): HasOne
    {
        return $this->hasOne(Order::class, 'id', 'order_id');
    }

    public function localCountry(): HasOne
    {
        return $this->hasOne(LocalCountry::class, 'id', 'local_country_id');
    }

    public function localRegion(): HasOne
    {
        return $this->hasOne(LocalCountryRegion::class, 'id', 'local_country_region_id');
    }
}
