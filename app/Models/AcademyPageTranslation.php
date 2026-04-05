<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

final class AcademyPageTranslation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'academy_pages_translations';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'academy_page_id',
        'language_id',
        'title',
        'link',
    ];

    public function language(): HasOne
    {
        return $this->hasOne(Language::class, 'id', 'language_id');
    }

    public function academyPage(): HasOne
    {
        return $this->hasOne(AcademyPage::class, 'id', 'academy_page_id');
    }
}
