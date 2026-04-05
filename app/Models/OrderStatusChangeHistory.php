<?php

namespace App\Models;

use App\Traits\DateFormatter;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class OrderStatusChangeHistory extends Model
{
    use DateFormatter, HasFactory;

    protected $fillable = [
        'order_id',
        'status',
        'description',
    ];

    public function order(): HasOne
    {
        return $this->hasOne(Order::class, 'id', 'order_id');
    }

    public function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->formatDate($value),
        );
    }
}
