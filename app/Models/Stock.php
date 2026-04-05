<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use MongoDB\Laravel\Eloquent\SoftDeletes;

final class Stock extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'product_color_id',
        'user_id',
        'type',
        'branch_stock_type',
        'count',
    ];

    public function productColor(): HasOne
    {
        return $this->hasOne(ProductColor::class, 'id', 'product_color_id');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }
}
