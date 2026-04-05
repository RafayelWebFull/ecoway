<?php

namespace App\Models;

use App\Enums\PromotionTypeEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Promotion extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'period_id',
        'created_by',
        'updated_by',
        'from_pv',
        'to_pv',
        'trigger_type',
        'access_to_promotion',
        'priority',
        'is_active',
        'start_date',
        'end_date',
        'type',
        'branch_scope',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'type' => PromotionTypeEnum::class,
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'access_to_promotion' => 'json',
    ];

    protected $dates = ['deleted_at'];

    public function products(): HasMany
    {
        return $this->hasMany(PromotionProduct::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(PromotionBranch::class);
    }

    public function syncProducts(): BelongsToMany
    {
        return $this->belongsToMany(ProductColor::class, 'promotion_products', 'promotion_id', 'product_colors_id')
            ->withPivot(['discount_percent', 'price_after', 'pv_after'])
            ->withTimestamps();
    }

    public function syncBranches(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'promotion_branches', 'promotion_id', 'branch_id')
            ->withTimestamps();
    }

    public function regionsForCountry(): BelongsToMany
    {
        return $this->belongsToMany(LocalCountryRegion::class,'promotion_country_regions','promotion_id', 'region_id')
            ->withPivot(['country_id'])
            ->withTimestamps();
    }

    public function regions(): HasMany
    {
        return $this->hasMany(PromotionCountryRegion::class, 'promotion_id', 'id');
    }

    public function files(): MorphOne
    {
        return $this->morphOne(File::class, 'fileable');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PromotionTranslation::class, 'promotion_id', 'id');
    }
}
