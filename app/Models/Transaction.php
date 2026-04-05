<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'period_id',
        'order_id',
        'user_id_to',
        'user_id_from',
        'wallet_id_to',
        'wallet_id_from',
        'amount',
        'type',
        'wallet_type',
        'order_payment_for_type',
        'currency_type',
        'bonus_type',
        'description',
    ];

    public function period(): HasOne
    {
        return $this->hasOne(Period::class, 'id', 'period_id');
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class, 'id', 'order_id');
    }

    public function userIdFrom(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id_from');
    }

    public function userIdTo(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id_to');
    }

    public function walletIdFrom(): HasOne
    {
        return $this->hasOne(Wallet::class, 'id', 'wallet_id_from');
    }

    public function walletIdTo(): HasOne
    {
        return $this->hasOne(Wallet::class, 'id', 'wallet_id_to');
    }

    public function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Carbon::parse($value)->format('Y/m/d H:i:m'),
        );
    }

}
