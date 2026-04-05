<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Page extends Model
{
    use HasFactory;

    protected $fillable = [
        'link',
        'is_in_footer',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(PageTranslation::class, 'page_id', 'id');
    }

    public function footerPage(): HasMany
    {
        return $this->hasMany(PageTranslation::class, 'page_id', 'id');
    }
}
