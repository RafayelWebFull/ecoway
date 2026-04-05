<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use MongoDB\Laravel\Eloquent\SoftDeletes;

final class StockOrderProductColor extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'stock_order_id',
        'stock_id',
        'count',
    ];

    public function stockOrder(): HasOne
    {
        return $this->hasOne(StockOrder::class, 'id', 'stock_order_id');
    }

    public function stock(): HasOne
    {
        return $this->hasOne(Stock::class, 'id', 'stock_id');
    }
}
