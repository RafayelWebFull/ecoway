<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class ReturnProductColor extends Model
{
    use HasFactory;

    protected $fillable = [
        'return_product_order_id',
        'stock_id',
        'quantity',
    ];

    public function stock(): HasOne
    {
        return $this->hasOne(Stock::class, 'id', 'stock_id');
    }

    public function stockWithTrashed(): HasOne
    {
        return $this->hasOne(Stock::class, 'id', 'stock_id')->withTrashed();
    }

    public function returnProductOrder(): HasOne
    {
        return $this->hasOne(ReturnProductOrder::class, 'id', 'return_product_order_id');
    }
}
