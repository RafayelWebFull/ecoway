<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PromotionProduct extends Model
{
    protected $fillable = [
        'promotion_id',
        'product_colors_id',
        'discounted_price',
        'discounted_point',
        'discount_percent',
    ];

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function productColor(): BelongsTo
    {
        return $this->belongsTo(ProductColor::class, 'product_colors_id');
    }
}
