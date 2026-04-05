<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class LandingSectionTranslation extends Model
{
    use HasFactory;

    protected $fillable = [
        'landing_section_id',
        'language_id',
        'title',
    ];

    public function language(): HasOne
    {
        return $this->hasOne(Language::class, 'id', 'language_id');
    }

    public function section(): HasOne
    {
        return $this->hasOne(LandingSection::class, 'id', 'landing_section_id');
    }
}
