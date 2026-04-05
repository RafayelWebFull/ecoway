<?php

namespace App\Models;

use App\Traits\DateFormatter;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Order extends Model
{
    use DateFormatter, HasFactory, SoftDeletes;

    protected $fillable = [
        'combined_order_id',
        'delivery_id',
        'withdraw_request_id',
        'pay_delivery_fee_request_id',
        'user_id',
        'warehouse_id',
        'promotion_id',
        'retired_user_id',
        'order_amount',
        'original_amount',
        'order_amount_gft',
        'order_owing_amount',
        'shipping_owing_amount',
        'shipping_amount',
        'order_payment_method',
        'shipping_payment_method',
        'point',
        'original_point',
        'shipping_payment_currency_type',
        'order_payment_currency_type',
        'status',
        'branch_stock_type',
        'recipient',
        'notify_me',
        'is_calculated',
        'is_paid_for_delivery',
    ];

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id')->withTrashed();
    }

    public function setting(): HasOne
    {
        return $this->hasOne(OrderSetting::class, 'order_id', 'id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'order_id', 'id');
    }

    public function orderLogs(): HasMany
    {
        return $this->hasMany(OrderProductColorLog::class, 'order_id', 'id');
    }

    public function productColorTranslationHistories(): HasMany
    {
        return $this->hasMany(ProductColorTranslationHistory::class, 'order_id', 'id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(OrderProductColorLog::class, 'order_id', 'id');
    }

    public function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->formatDate($value),
        );
    }

    public function updatedAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->formatDate($value),
        );
    }

    public function combinedOrder(): HasOne
    {
        return $this->hasOne(CombinedOrder::class, 'id', 'combined_order_id');
    }

    public function statusChangeHistory(): HasMany
    {
        return $this->hasMany(OrderStatusChangeHistory::class, 'order_id', 'id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'order_id', 'id');
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'delivery_id');
    }

    public function withdrawRequest(): HasOne
    {
        return $this->hasOne(DeliveryWithdrawRequest::class, 'id', 'withdraw_request_id');
    }

    public function payDeliveryFeeRequest(): HasOne
    {
        return $this->hasOne(DeliveryWithdrawRequest::class, 'id', 'pay_delivery_fee_request_id');
    }

    public function warehouse(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'warehouse_id');
    }

    public function promotionOrder(): HasMany
    {
        return $this->hasMany(PromotionOrder::class, 'order_id', 'id');
    }
}
