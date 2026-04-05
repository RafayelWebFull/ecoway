<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class PrivacyManagementPageTranslation extends Model
{
    use HasFactory;

    protected $fillable = [
        'privacy_management_page_id',
        'language_id',
        'title',
        'text',
    ];

    public function language(): HasOne
    {
        return $this->hasOne(Language::class, 'id', 'language_id');
    }

    public function privacyManagementPage(): HasOne
    {
        return $this->hasOne(PrivacyManagementPage::class, 'id', 'privacy_management_page_id');
    }
}
