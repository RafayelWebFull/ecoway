<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class MarketingInformationPage extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'slug',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(MarketingInfPageTranslation::class, 'marketing_inf_page_id', 'id');
    }

    public function marketingInfSubPages(): HasMany
    {
        return $this->hasMany(MarketingInfSubPage::class, 'marketing_inf_page_id', 'id');
    }
}
