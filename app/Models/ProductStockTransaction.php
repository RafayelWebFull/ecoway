<?php

namespace App\Models;

use App\Traits\DateFormatter;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

final class ProductStockTransaction extends Model
{
    use DateFormatter, HasFactory, SoftDeletes;

    protected $fillable = [
        'product_color_id',
        'stock_id_from',
        'stock_id_to',
        'count',
    ];

    public function productColor(): HasOne
    {
        return $this->hasOne(ProductColor::class, 'id', 'product_color_id');
    }

    public function stockIdFrom(): HasOne
    {
        return $this->hasOne(Stock::class, 'id', 'stock_id_from');
    }

    public function stockIdTo(): HasOne
    {
        return $this->hasOne(Stock::class, 'id', 'stock_id_to');
    }

    public function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->formatDate($value),
        );
    }
}
