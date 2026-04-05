<?php

namespace App\Models;

use App\Traits\DateFormatter;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class ProductColor extends Model
{
    use DateFormatter, HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'color_code',
        'code',
        'available_quantity',
        'is_priority_color',
        'available_gft',
        'product_id',
        'created_by',
        'updated_by',
        'is_available',
        'is_new',
        'is_new_color',
        'is_restocked',
        'is_bestseller',
    ];

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'fileable');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ProductColorTranslation::class, 'product_color_id', 'id');
    }

    public function product(): HasOne
    {
        return $this->hasOne(Product::class, 'id', 'product_id');
    }

    public function productColorTranslations(): HasMany
    {
        return $this->hasMany(ProductColorTranslation::class, 'product_color_id', 'id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class, 'product_color_id', 'id');
    }

    public function userProductColorAvailability(): HasOne
    {
        return $this->hasOne(UserProductColorAvailability::class, 'product_color_id', 'id');
    }

    public function creator(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'created_by');
    }

    public function modifier(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'updated_by');
    }

    public function orderProductColorLog(): HasMany
    {
        return $this->hasMany(OrderProductColorLog::class, 'product_color_id', 'id');
    }

    public function creatorName(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->creator?->name,
        );
    }

    public function modifierName(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->modifier?->name,
        );
    }

    public function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->formatDate($value),
        );
    }

    public function updatedAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->formatDate($value),
        );
    }

    public function deletedAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->formatDate($value),
        );
    }

    public function promotionProducts(): HasMany
    {
        return $this->hasMany(PromotionProduct::class, 'product_colors_id', 'id');
    }
}
