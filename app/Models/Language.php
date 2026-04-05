<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class Language extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'locale',
        'nickname',
        'is_active',
        'is_default',
    ];

    public function currency(): HasOne
    {
        return $this->hasOne(LocalCurrency::class, 'language_id', 'id');
    }
}
