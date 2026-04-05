<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class AcademyPage extends Model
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
        return $this->hasMany(AcademyPageTranslation::class, 'academy_page_id', 'id');
    }

    public function academySubPages(): HasMany
    {
        return $this->hasMany(AcademySubPage::class, 'academy_page_id', 'id');
    }
}
