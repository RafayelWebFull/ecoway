<?php

namespace App\Models;

use App\Traits\DateFormatter;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

final class CombinedOrder extends Model
{
    use DateFormatter, HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'main_order_id',
        'local_country_id',
        'local_country_region_id',
        'shipping_amount',
        'is_paid_for_delivery',
        'is_paid_by_receiver_wallet',
        'receiver_name',
        'phone_number',
        'address',
        'status',
        'info',
    ];

    protected $casts = [
        'is_paid_for_delivery' => 'boolean',
        'is_paid_by_receiver_wallet' => 'boolean',
    ];

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    public function localCountry(): HasOne
    {
        return $this->hasOne(LocalCountry::class, 'id', 'local_country_id');
    }

    public function localRegion(): HasOne
    {
        return $this->hasOne(LocalCountryRegion::class, 'id', 'local_country_region_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'combined_order_id', 'id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'combined_order_id', 'id');
    }

    public function mainOrder(): HasOne
    {
        return $this->hasOne(Order::class, 'id', 'main_order_id');
    }

    public function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->formatDate($value)
        );
    }

    public function updatedAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->formatDate($value)
        );
    }
}
