<?php

namespace App\Models;

use App\Traits\DateFormatter;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Notification extends Model
{
    use DateFormatter, HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'sender_id',
        'notification_type_id',
        'is_read',
    ];

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    public function sender(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'sender_id');
    }

    public function notificationType(): HasOne
    {
        return $this->hasOne(NotificationType::class, 'id', 'notification_type_id');
    }

    public function notificationReceivers(): HasMany
    {
        return $this->hasMany(NotificationReceiver::class, 'notification_id', 'id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(NotificationTranslation::class, 'notification_id', 'id');
    }

    public function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->formatDate($value)
        );
    }
}
