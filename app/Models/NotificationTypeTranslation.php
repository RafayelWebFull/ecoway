<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

final class NotificationTypeTranslation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'notification_type_id',
        'language_id',
        'translation',
    ];

    public function language(): HasOne
    {
        return $this->hasOne(Language::class, 'id', 'language_id');
    }

    public function notificationType(): HasOne
    {
        return $this->hasOne(NotificationType::class, 'id', 'notification_type_id');
    }
}
