<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

final class LandingSubSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'landing_section_id',
    ];

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'fileable');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(LandingSubSectionTranslation::class, 'landing_sub_section_id', 'id');
    }

    public function section(): HasOne
    {
        return $this->hasOne(LandingSection::class, 'id', 'landing_section_id');
    }
}
