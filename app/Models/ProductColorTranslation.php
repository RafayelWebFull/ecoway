<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class ProductColorTranslation extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'product_color_id',
        'language_id',
        'color_name',
    ];

    public function language(): HasOne
    {
        return $this->hasOne(Language::class, 'id', 'language_id');
    }

    public function productColor(): HasOne
    {
        return $this->hasOne(ProductColor::class, 'id', 'product_color_id');
    }

    public function languageLocale(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->language?->locale,
        );
    }
}
