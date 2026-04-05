<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PromotionOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'promotion_id',
    ];

    public function promotionProduct(): BelongsTo
    {
        return $this->belongsTo(PromotionProduct::class, 'promotion_id','promotion_id');
    }
}
