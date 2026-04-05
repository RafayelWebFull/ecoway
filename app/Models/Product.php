<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

final class Product extends Model
{
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'code',
        'price_cu',
        'price_gft',
        'point',
        'slug',
        'brand_id',
        'available_gft',
        'is_available',
    ];

    public function productCategories(): BelongsToMany
    {
        return $this->belongsToMany(ProductCategory::class, 'category_product', 'product_id', 'product_category_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ProductTranslation::class, 'product_id', 'id');
    }

    public function colors(): HasMany
    {
        return $this->hasMany(ProductColor::class, 'product_id', 'id');
    }

    public function relatedProducts(): BelongsToMany
    {
        return $this->belongsToMany(ProductColor::class, 'related_products', 'product_id', 'related_product_color_id');
    }

    public function brand(): HasOne
    {
        return $this->hasOne(Brand::class, 'id', 'brand_id');
    }

    public function files(): MorphOne
    {
        return $this->morphOne(File::class, 'fileable');
    }

    public function brandName(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->brand?->name,
        );
    }

    public function promotion(): BelongsToMany
    {
        return $this->belongsToMany(PromotionProduct::class);
    }
}
