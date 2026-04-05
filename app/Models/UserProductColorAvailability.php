<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class UserProductColorAvailability extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'product_color_id',
        'quantity',
        'gft_quantity',
    ];

    public function user(): hasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    public function productColor(): hasOne
    {
        return $this->hasOne(ProductColor::class, 'id', 'product_color_id');
    }
}
