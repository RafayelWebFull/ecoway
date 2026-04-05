<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use MongoDB\Laravel\Eloquent\SoftDeletes;

final class StaticTranslation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'static_translation_key_id',
        'language_id',
        'content',
    ];

    public function staticTranslationKey(): HasOne
    {
        return $this->hasOne(StaticTranslationKey::class, 'id', 'static_translation_key_id');
    }

    public function language(): HasOne
    {
        return $this->hasOne(Language::class, 'id', 'language_id');
    }
}
