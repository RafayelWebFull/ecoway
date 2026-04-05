<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class StaticTranslationKey extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'key',
        'is_active',
    ];

    public function staticTranslations(): HasMany
    {
        return $this->hasMany(StaticTranslation::class, 'static_translation_key_id', 'id');
    }
}
