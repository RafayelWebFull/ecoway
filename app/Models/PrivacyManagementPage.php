<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class PrivacyManagementPage extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'is_active',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(PrivacyManagementPageTranslation::class, 'privacy_management_page_id', 'id');
    }
}
