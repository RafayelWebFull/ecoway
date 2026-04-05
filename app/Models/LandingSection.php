<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

final class LandingSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
    ];


    public function translations(): HasMany
    {
        return $this->hasMany(LandingSectionTranslation::class, 'landing_section_id', 'id');
    }

    public function subSections(): HasMany
    {
        return $this->hasMany(LandingSubSection::class, 'landing_section_id', 'id');
    }

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'fileable');
    }
}
