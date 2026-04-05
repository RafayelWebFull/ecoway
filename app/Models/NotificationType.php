<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class NotificationType extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'is_active',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(NotificationTypeTranslation::class, 'notification_type_id', 'id');
    }
}
