<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class ReturnProductOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'status',
    ];

    public function branch(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'branch_id');
    }

    public function returnProductColors(): HasMany
    {
        return $this->hasMany(ReturnProductColor::class, 'return_product_order_id', 'id');
    }
}
