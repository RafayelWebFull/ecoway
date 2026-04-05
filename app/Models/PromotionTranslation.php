<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class PromotionTranslation extends Model
{
    use HasFactory;

    protected $fillable = [
        'description',
        'language_id',
        'promotion_id',
    ];

    public function language(): HasOne
    {
        return $this->hasOne(Language::class, 'id', 'language_id');
    }

    public function languageLocale(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->language?->locale,
        );
    }
}
