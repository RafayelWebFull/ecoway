<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class LandingSubSectionTranslation extends Model
{
    use HasFactory;

    protected $fillable = [
        'landing_sub_section_id',
        'language_id',
        'title',
        'text',
        'video_link',
    ];

    public function language(): HasOne
    {
        return $this->hasOne(Language::class, 'id', 'language_id');
    }

    public function subSection(): HasOne
    {
        return $this->hasOne(LandingSubSection::class, 'id', 'landing_sub_section_id');
    }
}
