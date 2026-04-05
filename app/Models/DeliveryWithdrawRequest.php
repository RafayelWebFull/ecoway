<?php

namespace App\Models;

use App\Enums\WithdrawRequestTypeEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class DeliveryWithdrawRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'delivery_id',
        'period_id',
        'comment',
        'status',
        'accepted_status',
        'is_read',
        'receiver_type',
        'type',
    ];

    /**
     * Relationship with orders (via delivery_id).
     */
    public function payForWithdrawOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'withdraw_request_id', 'id');
    }

    public function payForDeliveryOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'pay_delivery_fee_request_id', 'id');
    }

    public function getOrdersAttribute()
    {
        return match ((int) $this->type) {
            WithdrawRequestTypeEnum::FOR_ORDER->value => $this->payForWithdrawOrders,
            WithdrawRequestTypeEnum::FOR_DELIVERY->value => $this->payForDeliveryOrders,
            default => collect(),
        };
    }

    public function period(): HasOne
    {
        return $this->hasOne(Period::class, 'id', 'period_id');
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'delivery_id');
    }
}
