<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class PageTranslation extends Model
{
    use HasFactory;

    protected $fillable = [
        'page_id',
        'language_id',
        'name',
    ];

    public function language(): HasOne
    {
        return $this->hasOne(Language::class, 'id', 'language_id');
    }

    public function page(): HasOne
    {
        return $this->hasOne(Page::class, 'id', 'page_id');
    }
}
